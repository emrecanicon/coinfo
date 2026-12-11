"""Algoritmik sinyal motoru: FinBERT duygu skoru (0-100) + canlı fiyat/24s değişim → sinyal, güven, hedef, stop-loss.

Algoritma (şeffaf, ayarlanabilir; yatırım tavsiyesi DEĞİLDİR)
  duygu bileşeni   S = (skor − 50) / 50                       ∈ [−1, 1]
  momentum bileşeni M = tanh(24s değişim % / ölçek)           ∈ (−1, 1)   ölçek: kripto 4 %, hisse 2 %
  bileşik          C = 0.65·S + 0.35·M
  sinyal           C ≥ .55 GÜÇLÜ AL · ≥ .20 AL · ≤ −.55 GÜÇLÜ SAT · ≤ −.20 SAT · aksi NÖTR
  güven (%)        45 + 50·|C|  (+5 duygu/momentum aynı yönde, −10 zıt yönde; −6 az örnek; −4 bayat fiyat; −3 gecikmeli hisse verisi;
                   duygu verisi yoksa en çok %40) → [30, 95] aralığına kırpılır
  seviyeler        band = |24s değişim|·1.2, alt/üst sınır içinde (kripto %1.5–12, hisse %1–6)
                   AL: hedef = fiyat·(1 + band·k), stop = fiyat·(1 − band·0.6); SAT aynalı; k = 1.5 (normal) / 2.0 (güçlü)
"""
import math
import time
from typing import Callable, Dict, List, Optional

SIGNALS = ("GÜÇLÜ AL", "AL", "NÖTR", "SAT", "GÜÇLÜ SAT")
W_SENT, W_MOM = 0.65, 0.35
SCALE = {"crypto": 4.0, "stock": 2.0}
BAND = {"crypto": (1.5, 12.0), "stock": (1.0, 6.0)}
HORIZON = {"GÜÇLÜ AL": "1-3 gün", "AL": "1-3 gün", "NÖTR": "—", "SAT": "1-3 gün", "GÜÇLÜ SAT": "1-3 gün"}


def _round_price(p: float) -> float:
    return round(p, 2 if p >= 1 else 4 if p >= 0.01 else 6)


def classify(c: float) -> str:
    return "GÜÇLÜ AL" if c >= 0.55 else "AL" if c >= 0.20 else "GÜÇLÜ SAT" if c <= -0.55 else "SAT" if c <= -0.20 else "NÖTR"


def compute_signal(symbol: str, quote: dict, sentiment: Optional[dict]) -> dict:
    """quote: MarketService çıktısı; sentiment: SentimentFeed.get çıktısı veya None."""
    kind, price, chg = quote["kind"], float(quote["price"]), float(quote["change_pct"])
    has_sent = sentiment is not None
    score = float(sentiment["score"]) if has_sent else 50.0
    n = int(sentiment["n"]) if has_sent else 0

    s = (score - 50.0) / 50.0
    m = math.tanh(chg / SCALE[kind])
    c = W_SENT * s + W_MOM * m
    signal = classify(c)

    agree = (s > 0.1 and m > 0.1) or (s < -0.1 and m < -0.1)
    clash = (s > 0.2 and m < -0.2) or (s < -0.2 and m > 0.2)
    conf = 45 + 50 * abs(c) + (5 if agree else -10 if clash else 0)
    if has_sent and n < 5:
        conf -= 6
    if quote.get("stale"):
        conf -= 4
    if quote.get("delayed"):
        conf -= 3
    if not has_sent:
        conf = min(conf, 40)
    conf = int(round(max(30, min(95, conf))))

    lo, hi = BAND[kind]
    band = max(lo, min(hi, abs(chg) * 1.2)) / 100
    target = stop = None
    if signal in ("AL", "GÜÇLÜ AL"):
        k = 2.0 if signal == "GÜÇLÜ AL" else 1.5
        target, stop = price * (1 + band * k), price * (1 - band * 0.6)
    elif signal in ("SAT", "GÜÇLÜ SAT"):
        k = 2.0 if signal == "GÜÇLÜ SAT" else 1.5
        target, stop = price * (1 - band * k), price * (1 + band * 0.6)

    reasons: List[str] = []
    reasons.append(f"FinBERT duygu skoru {score:.0f}/100" + (f" ({n} paylaşım)" if has_sent else " — veri yok, nötr varsayıldı"))
    reasons.append(f"24s fiyat değişimi {chg:+.2f}%")
    if clash:
        reasons.append("Duygu ve fiyat zıt yönde → güven düşürüldü")
    elif agree:
        reasons.append("Duygu ve fiyat aynı yönde → güven artırıldı")
    if quote.get("delayed"):
        reasons.append("Hisse verisi gecikmeli / piyasa saatine bağlı")

    return {
        "symbol": symbol, "name": quote.get("name"), "kind": kind, "signal": signal,
        "confidence": conf, "composite": round(c, 3),
        "price": _round_price(price), "change_pct": round(chg, 2),
        "target_price": _round_price(target) if target else None,
        "stop_loss": _round_price(stop) if stop else None,
        "risk_reward": round(k / 0.6, 2) if target else None,
        "horizon": HORIZON[signal],
        "sentiment_score": round(score, 1) if has_sent else None, "sentiment_n": n,
        "sentiment_engine": sentiment["engine"] if has_sent else None,
        "price_source": quote.get("source"), "volume_usd": quote.get("volume_usd"),
        "reasons": reasons, "generated_at": int(time.time() * 1000),
    }


class SignalEngine:
    def __init__(self, market, feed):
        self.market, self.feed = market, feed

    def one(self, symbol: str) -> Optional[dict]:
        q = self.market.quote(symbol)
        return compute_signal(symbol.upper(), q, self.feed.get(symbol)) if q else None

    def latest(self) -> List[dict]:
        out = []
        for p in self.market.prices()["items"]:
            out.append(compute_signal(p["symbol"], p, self.feed.get(p["symbol"])))
        order = {s: i for i, s in enumerate(SIGNALS)}
        return sorted(out, key=lambda x: (-x["confidence"], order[x["signal"]]))
