"""Herkese açık, API anahtarı gerektirmeyen fiyat sağlayıcıları. Her fonksiyon {sembol: quote} sözlüğü döndürür ve
hata durumunda İSTİSNA FIRLATIR (üst katman bir sonraki sağlayıcıya geçer). Ağ erişimi `fetch` parametresiyle enjekte edilir → testlerde sahte veri.

Quote: {"price": float, "change_pct": float, "volume_usd": float|None, "source": str}

Not: Yanıt biçimleri sağlayıcıların belgelerine göre yazıldı; kendi makinende canlı doğrulamak için `python -m scripts.check_market`.
"""
import csv
import io
import json
import urllib.parse
import urllib.request
from typing import Callable, Dict, Iterable, Optional

from services.assets import Asset

UA = "Mozilla/5.0 (compatible; COINFO/0.2; +http://localhost)"
Fetch = Callable[[str], str]   # url -> gövde metni (hata → istisna)


def http_get(url: str, timeout: float = 6.0, ua: Optional[str] = None, headers: Optional[dict] = None) -> str:
    h = {"User-Agent": ua or UA, "Accept": "application/json,text/csv,application/rss+xml,*/*"}
    h.update(headers or {})
    req = urllib.request.Request(url, headers=h)
    with urllib.request.urlopen(req, timeout=timeout) as r:   # noqa: S310 (sabit https adresleri)
        return r.read().decode("utf-8", "replace")


def _f(v) -> Optional[float]:
    try:
        x = float(v)
        return x if x == x and x not in (float("inf"), float("-inf")) else None
    except (TypeError, ValueError):
        return None


def binance(assets: Iterable[Asset], fetch: Fetch) -> Dict[str, dict]:
    """GET /api/v3/ticker/24hr?symbols=[...] → lastPrice, priceChangePercent, quoteVolume (USDT ≈ USD)."""
    m = {a.binance: a.sym for a in assets if a.binance}
    if not m:
        return {}
    url = "https://api.binance.com/api/v3/ticker/24hr?symbols=" + urllib.parse.quote(json.dumps(list(m), separators=(",", ":")))
    data = json.loads(fetch(url))
    out = {}
    for row in data if isinstance(data, list) else []:
        sym = m.get(row.get("symbol"))
        price, chg = _f(row.get("lastPrice")), _f(row.get("priceChangePercent"))
        if sym and price and price > 0 and chg is not None:
            out[sym] = {"price": price, "change_pct": chg, "volume_usd": _f(row.get("quoteVolume")), "source": "binance"}
    return out


def coingecko(assets: Iterable[Asset], fetch: Fetch) -> Dict[str, dict]:
    """GET /api/v3/simple/price?ids=..&vs_currencies=usd&include_24hr_change=true&include_24hr_vol=true"""
    m = {a.coingecko: a.sym for a in assets if a.coingecko}
    if not m:
        return {}
    url = ("https://api.coingecko.com/api/v3/simple/price?ids=" + ",".join(m)
           + "&vs_currencies=usd&include_24hr_change=true&include_24hr_vol=true")
    data = json.loads(fetch(url))
    out = {}
    for cid, sym in m.items():
        row = data.get(cid) if isinstance(data, dict) else None
        if not isinstance(row, dict):
            continue
        price, chg = _f(row.get("usd")), _f(row.get("usd_24h_change"))
        if price and price > 0 and chg is not None:
            out[sym] = {"price": price, "change_pct": chg, "volume_usd": _f(row.get("usd_24h_vol")), "source": "coingecko"}
    return out


def yahoo(assets: Iterable[Asset], fetch: Fetch) -> Dict[str, dict]:
    """Resmî olmayan chart uç noktası: meta.regularMarketPrice, meta.chartPreviousClose, meta.regularMarketVolume.
    Hisse başına bir istek; bir sembol başarısız olursa diğerleri etkilenmez. Hiç sonuç yoksa istisna fırlatır."""
    out, last_err = {}, None
    for a in assets:
        if not a.yahoo:
            continue
        try:
            data = json.loads(fetch(f"https://query1.finance.yahoo.com/v8/finance/chart/{a.yahoo}?interval=1d&range=5d"))
            meta = data["chart"]["result"][0]["meta"]
            price = _f(meta.get("regularMarketPrice"))
            prev = _f(meta.get("chartPreviousClose")) or _f(meta.get("previousClose"))
            if price and price > 0 and prev and prev > 0:
                vol = _f(meta.get("regularMarketVolume"))
                out[a.sym] = {"price": price, "change_pct": (price - prev) / prev * 100,
                              "volume_usd": price * vol if vol else None, "source": "yahoo"}
        except Exception as exc:  # noqa: BLE001
            last_err = exc
    if not out and last_err:
        raise last_err
    return out


def stooq(assets: Iterable[Asset], fetch: Fetch) -> Dict[str, dict]:
    """CSV: Symbol,Date,Time,Open,High,Low,Close,Volume. Önceki kapanış verilmediği için değişim = (Close−Open)/Open
    (gün içi yaklaşık değer; gecikmeli veri). Yalnızca Yahoo başarısız olursa kullanılır."""
    m = {a.stooq.upper(): a.sym for a in assets if a.stooq}
    if not m:
        return {}
    text = fetch("https://stooq.com/q/l/?s=" + "+".join(s.lower() for s in m) + "&f=sd2t2ohlcv&h&e=csv")
    out = {}
    for row in csv.DictReader(io.StringIO(text)):
        sym = m.get((row.get("Symbol") or "").upper())
        o, c, v = _f(row.get("Open")), _f(row.get("Close")), _f(row.get("Volume"))
        if sym and o and c and o > 0 and c > 0:
            out[sym] = {"price": c, "change_pct": (c - o) / o * 100, "volume_usd": c * v if v else None, "source": "stooq"}
    return out
