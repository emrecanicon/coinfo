"""Metin ön işleme ve dil tespiti (bağımlılık gerektirmez)."""
import re

_URL = re.compile(r"https?://\S+|www\.\S+", re.I)
_MENTION = re.compile(r"@\w+")
_SPACES = re.compile(r"\s+")

_TR_CHARS = set("çğışöüÇĞİŞÖÜ")
_TR_WORDS = {
    "ve", "bir", "bu", "şu", "için", "icin", "ile", "da", "de", "mi", "mı", "mu", "mü", "çok", "cok", "daha", "gibi",
    "ama", "fakat", "bugün", "bugun", "değil", "degil", "var", "yok", "olarak", "ben", "sen", "biz", "hala", "hâlâ",
    "kadar", "sonra", "önce", "once", "yine", "ise", "veya", "ya", "en", "bence", "gerçekten", "gercekten",
}


def clean_text(text: str) -> str:
    """URL ve @kullanıcı adlarını siler; $BTC → BTC, #etiket → etiket; boşlukları sadeleştirir."""
    t = _URL.sub(" ", text)
    t = _MENTION.sub(" ", t)
    t = t.replace("$", "").replace("#", "")
    return _SPACES.sub(" ", t).strip()


def detect_language(text: str) -> str:
    """Hafif sezgisel dil tespiti: 'tr' veya 'en'. (Üretimde fastText / langdetect ile değiştirilebilir.)"""
    if any(ch in _TR_CHARS for ch in text):
        return "tr"
    words = re.findall(r"[a-zA-ZçğıöşüÇĞİÖŞÜ]+", text.lower())
    if not words:
        return "en"
    hits = sum(1 for w in words if w in _TR_WORDS)
    return "tr" if hits >= 2 or (hits == 1 and len(words) <= 4) else "en"
