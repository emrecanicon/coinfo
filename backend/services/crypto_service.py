"""Canlı piyasa veri servisi: kripto (Binance → CoinGecko) ve hisse (Yahoo → Stooq) fiyatları, TTL önbellekli.

Dayanıklılık
  • Sağlayıcı zinciri: birincil başarısız olursa eksik kalan semboller için sıradaki sağlayıcı denenir.
  • Stale-while-error: tüm sağlayıcılar çökerse son bilinen fiyat `stale=true` ile `max_stale` saniyeye kadar sunulur;
    daha eskisi atılır → ön yüz o varlık için mock veriye düşer.
  • Önbellek: kripto `crypto_ttl`, hisse `stock_ttl` saniye → ön yüz sık sorgulasa da dış API'ye sınırsız istek gitmez.
  • Eşzamanlı istekler tek kilitle birleştirilir (aynı anda tek dış çağrı).
"""
import logging
import threading
import time
from typing import Callable, Dict, List, Optional

from services import market_providers as mp
from services.assets import BY_SYM, TICKER_ORDER, TRACKED, Asset

log = logging.getLogger("coinfo.market")

CHAINS = {
    "crypto": [("binance", mp.binance), ("coingecko", mp.coingecko)],
    "stock": [("yahoo", mp.yahoo), ("stooq", mp.stooq)],
}


class MarketService:
    def __init__(self, fetch: Callable[[str], str] = mp.http_get, crypto_ttl: float = 10.0, stock_ttl: float = 60.0,
                 max_stale: float = 600.0, clock: Callable[[], float] = time.time):
        self.fetch, self.clock, self.max_stale = fetch, clock, max_stale
        self.ttl = {"crypto": crypto_ttl, "stock": stock_ttl}
        self._quotes: Dict[str, dict] = {}          # sym -> {price, change_pct, volume_usd, source, ts}
        self._refreshed: Dict[str, float] = {"crypto": 0.0, "stock": 0.0}
        self._errors: Dict[str, str] = {}
        self._lock = threading.Lock()

    # ---- yenileme ----
    def _refresh(self, kind: str) -> None:
        assets = [a for a in TRACKED if a.kind == kind]
        missing: List[Asset] = list(assets)
        now = self.clock()
        for name, fn in CHAINS[kind]:
            if not missing:
                break
            try:
                got = fn(missing, self.fetch)
            except Exception as exc:  # noqa: BLE001 — her sağlayıcı hatası bir sonrakine geçiş sebebidir
                self._errors[name] = f"{type(exc).__name__}: {exc}"[:200]
                log.warning("Piyasa sağlayıcısı başarısız (%s): %s", name, self._errors[name])
                continue
            self._errors.pop(name, None)
            for sym, q in got.items():
                self._quotes[sym] = {**q, "ts": now}
            missing = [a for a in missing if a.sym not in got]
        self._refreshed[kind] = now   # başarısız olsa da bir süre tekrar denememek için (yük/ban koruması)

    def _ensure_fresh(self) -> None:
        with self._lock:
            now = self.clock()
            for kind in ("crypto", "stock"):
                # tamamen başarısız denemelerden sonra bile en fazla 5 sn'de bir tekrar dene
                age = now - self._refreshed[kind]
                has_all = all(a.sym in self._quotes and now - self._quotes[a.sym]["ts"] <= self.ttl[kind] + 1
                              for a in TRACKED if a.kind == kind)
                if age >= self.ttl[kind] or (not has_all and age >= 5):
                    self._refresh(kind)

    # ---- dış arayüz ----
    def quote(self, sym: str) -> Optional[dict]:
        self._ensure_fresh()
        return self._public(sym.upper())

    def _public(self, sym: str) -> Optional[dict]:
        q, a, now = self._quotes.get(sym), BY_SYM.get(sym), self.clock()
        if not q or not a:
            return None
        age = now - q["ts"]
        if age > self.max_stale:
            return None
        return {
            "symbol": sym, "name": a.name, "kind": a.kind,
            "price": q["price"], "change_pct": round(q["change_pct"], 2), "volume_usd": q.get("volume_usd"),
            "source": q["source"], "updated_at": int(q["ts"] * 1000),
            "stale": age > self.ttl[a.kind] * 3 + 5,
            "delayed": a.kind == "stock",   # hisseler gecikmeli / piyasa saatlerine bağlıdır
        }

    def prices(self) -> dict:
        self._ensure_fresh()
        items = [p for p in (self._public(a.sym) for a in TRACKED) if p]
        return {"count": len(items), "tracked": len(TRACKED), "updated_at": int(self.clock() * 1000),
                "providers_failed": sorted(self._errors), "items": items}

    def ticker(self) -> dict:
        self._ensure_fresh()
        by = {p["symbol"]: p for p in (self._public(a.sym) for a in TRACKED) if p}
        items = [{"symbol": s, "price": by[s]["price"], "change_pct": by[s]["change_pct"], "stale": by[s]["stale"]}
                 for s in TICKER_ORDER if s in by]
        return {"count": len(items), "updated_at": int(self.clock() * 1000), "items": items}
