"""Yedek (fallback) duygu analizörü — YAPAY ZEKA DEĞİL, anahtar kelime sözlüğü.

Amaç: model henüz indirilmemişse / yüklenemediyse ya da Türkçe model tanımlı değilse API'nin 500 vermek yerine
çalışmaya devam etmesi ve ön yüz geliştirmesinin bloke olmaması. Yanıttaki `engine: "lexicon"` alanı bunu açıkça belirtir.
Güven değeri bilinçli olarak düşük tutulur (en fazla 0.80)."""
import re
from typing import Dict, List

# Türkçe kökler (önek eşleşmesi; sonu boşlukla biten girdi "tam kelime" demektir) ve İngilizce kelimeler.
_POS = (
    "yüksel", "yuksel", "artış", "artis", "arttı", "artti", "artıyor", "artiyor", "artan", "rekor", "boğa", "boga", "alım ", "alim ",
    "güçlü", "guclu", "kazanç", "kazanc", "kâr", "kar ", "toparlan", "olumlu", "iyimser", "fırsat", "firsat", "onay", "büyüme", "buyume",
    "ralli", "uçtu", "uctu", "birikim",
    "bullish", "surge", "rally", "soar", "beat", "upgrade", "profit", "growth", "record", "gain", "breakout", "moon", "pump", "buy ",
    "strong", "optimis", "approve", "adoption", "accumulat",
)
_NEG = (
    "düşüş", "dusus", "düşt", "dust", "düşen", "düşm", "çök", "satış", "satis", "satış baskı", "ayı ", "ayi ", "kayıp", "kayip",
    "zarar", "kırıl", "kiril", "panik", "olumsuz", "temkinli", "risk", "davası", "davasi", "dava ", "hack", "iflas", "dolandır", "dolandir",
    "likidasyon", "baskı", "baski", "belirsiz",
    "bearish", "crash", "dump", "plunge", "plummet", "miss ", "downgrade", "lawsuit", "fraud", "loss", "selloff", "sell-off", "decline",
    "fear", "scam", "bankrupt", "liquidat", "weak", "reject",
)
_POS_EMOJI = set("🚀📈💎🟢🔥✅")
_NEG_EMOJI = set("📉🔻🔴💀⚠😱❌")
_NEGATORS = {"değil", "degil", "yok", "not", "no", "never", "hiç", "hic", "without"}
_TOKEN = re.compile(r"[a-zA-ZçğıöşüÇĞİÖŞÜ\-]+")


def _matches(tok: str, stems) -> bool:
    padded = tok + " "
    return any(tok.startswith(st) or padded.startswith(st) for st in stems)


_TR_NEG_SUFFIX = re.compile(r"(m[ıiuü]yor|mez|maz|madı|medi|mamış|memiş)$")


def _negated(tokens: List[str], i: int) -> bool:
    if _TR_NEG_SUFFIX.search(tokens[i]):     # Türkçe olumsuzluk eki: yükselmiyor, artmaz ...
        return True
    return any(w in _NEGATORS for w in tokens[max(0, i - 1): i] + tokens[i + 1: i + 2])


class LexiconAnalyzer:
    name = "keyword-lexicon-v1"
    CAP = 0.80  # sözlük yöntemi bir model kadar güvenilir değildir: güven üst sınırı

    def predict(self, texts: List[str]) -> List[Dict[str, float]]:
        return [self._one(t) for t in texts]

    def _one(self, text: str) -> Dict[str, float]:
        tokens = [w.lower() for w in _TOKEN.findall(text)]
        pos = sum(1 for ch in text if ch in _POS_EMOJI)
        neg = sum(1 for ch in text if ch in _NEG_EMOJI)
        for i, tok in enumerate(tokens):
            is_pos, is_neg = _matches(tok, _POS), _matches(tok, _NEG)
            if not (is_pos or is_neg):
                continue
            if _negated(tokens, i):          # "yükselmiyor / not bullish" → ters yöne say
                is_pos, is_neg = is_neg, is_pos
            pos += int(is_pos)
            neg += int(is_neg)
        mag = pos + neg
        if mag == 0:
            return {"positive": 0.10, "negative": 0.10, "neutral": 0.80}
        neutral = max(0.10, 0.60 / (1 + mag))
        rest = 1.0 - neutral
        probs = {"positive": rest * pos / mag, "negative": rest * neg / mag, "neutral": neutral}
        top = max(probs, key=probs.get)
        if probs[top] > self.CAP:            # fazlayı diğer iki sınıfa eşit dağıt
            excess = probs[top] - self.CAP
            probs[top] = self.CAP
            for k in probs:
                if k != top:
                    probs[k] += excess / 2
        return probs
