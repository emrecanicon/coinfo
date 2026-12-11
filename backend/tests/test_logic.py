"""Çerçevesiz (FastAPI gerektirmeyen) mantık testleri: python -m pytest tests/test_logic.py  veya  python tests/test_logic.py"""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from models.schemas import AnalyzeRequest, BatchResponse, SentimentResult  # noqa: E402
from services.lexicon_service import LexiconAnalyzer  # noqa: E402
from services.sentiment_service import SentimentService, build_result  # noqa: E402
from services.text_utils import clean_text, detect_language  # noqa: E402


class StubModel:
    """FinBERT yerine geçen sahte model (torch gerektirmez)."""
    model_name = "stub/finbert"
    loaded = True
    device = "cpu"
    error = None

    def __init__(self, fail=False):
        self.calls = []
        self.fail = fail

    def predict(self, texts):
        if self.fail:
            raise RuntimeError("boom")
        self.calls.append(list(texts))
        return [{"positive": 0.7, "negative": 0.1, "neutral": 0.2} for _ in texts]


def test_clean_and_language():
    assert clean_text("Bak https://x.com/a @elon $BTC #moon  yükseliyor") == "Bak BTC moon yükseliyor"
    assert detect_language("BTC bugün 75k'ya ulaşacak") == "tr"
    assert detect_language("Whales are accumulating, bullish breakout") == "en"
    assert detect_language("Hacim düşük ve yön yok") == "tr"
    assert detect_language("🚀🚀") == "en"


def test_lexicon():
    L = LexiconAnalyzer()
    pos, neg, neu, flip = L.predict(["BTC bullish rally 🚀", "Bitcoin crash, panic selloff", "Hacim ortalamanın altında", "Yükselmiyor"])
    assert pos["positive"] > 0.5 and neg["negative"] > 0.5 and neu["neutral"] > 0.5
    assert flip["negative"] > flip["positive"]            # Türkçe olumsuzluk eki
    for p in (pos, neg, neu, flip):
        assert abs(sum(p.values()) - 1) < 1e-9 and max(p.values()) <= 0.8 + 1e-9


def test_score_formula():
    r = build_result({"positive": 0.9, "negative": 0.05, "neutral": 0.05}, language="en", engine="finbert", model="m", latency_ms=1, symbol="btc")
    assert r["label"] == "positive" and r["label_tr"] == "POZİTİF" and r["score"] == 93 and r["symbol"] == "BTC"
    r = build_result({"positive": 0.0, "negative": 1.0, "neutral": 0.0}, language="en", engine="finbert", model="m", latency_ms=1, symbol=None)
    assert r["score"] == 0 and r["label_tr"] == "NEGATİF"
    r = build_result({"positive": 0.1, "negative": 0.1, "neutral": 0.8}, language="tr", engine="lexicon", model="m", latency_ms=1, symbol=None)
    assert r["score"] == 50 and r["label_tr"] == "NÖTR"
    SentimentResult(**r)                                  # şemaya uyuyor


def test_engine_routing_and_batching():
    svc = SentimentService("stub/finbert")
    svc.en = StubModel()
    out = svc.analyze_many([("Stock surges on record profit", "NVDA", "auto"), ("Hacim düşük, yön yok", None, "auto"), ("Bearish crash", None, "en")])
    assert [o["engine"] for o in out] == ["finbert", "lexicon", "finbert"]     # TR modeli yok → sözlük
    assert [o["language"] for o in out] == ["en", "tr", "en"]
    assert svc.en.calls == [["Stock surges on record profit", "Bearish crash"]]  # İngilizce metinler TEK toplu çağrıda
    assert out[0]["symbol"] == "NVDA"
    BatchResponse(count=3, total_latency_ms=1.0, results=[{**o, "id": i} for i, o in enumerate(out)])


def test_fallback_when_model_fails_or_missing():
    svc = SentimentService("stub/finbert")
    svc.en = StubModel(fail=True)
    assert svc.analyze_many([("Bullish rally", None, "auto")])[0]["engine"] == "lexicon"
    svc2 = SentimentService("stub/finbert", allow_fallback=False)
    svc2.en = StubModel(fail=True)
    try:
        svc2.analyze_many([("Bullish rally", None, "auto")])
        raise AssertionError("RuntimeError bekleniyordu")
    except RuntimeError:
        pass
    svc4 = SentimentService("stub/finbert", allow_fallback=False)   # model yok + yedek kapalı → hata (API 503 döner)
    try:
        svc4.analyze_many([("crash", None, "en")])
        raise AssertionError("RuntimeError bekleniyordu")
    except RuntimeError:
        pass
    svc3 = SentimentService("stub/finbert")           # model hiç yüklenmedi
    assert svc3.ready is False and svc3.analyze_many([("crash", None, "en")])[0]["engine"] == "lexicon"


def test_request_validation():
    assert AnalyzeRequest(text="  merhaba  ").text == "merhaba"
    for bad in ({"text": "   "}, {"text": "x" * 2001}, {"text": "ok", "symbol": "BT C!"}, {"text": "ok", "language": "de"}):
        try:
            AnalyzeRequest(**bad)
            raise AssertionError(f"reddedilmeliydi: {bad}")
        except AssertionError:
            raise
        except Exception:
            pass


if __name__ == "__main__":
    for name, fn in list(globals().items()):
        if name.startswith("test_"):
            fn()
            print("OK ", name)
