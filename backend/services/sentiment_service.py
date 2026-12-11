"""Orkestrasyon: dil tespiti → motor seçimi (FinBERT / Türkçe model / yedek sözlük) → ortak sonuç biçimi.

Motor seçimi
  İngilizce metin  → FinBERT (yüklüyse) → değilse sözlük yedeği
  Türkçe metin     → TR modeli (tanımlı ve yüklüyse) → değilse sözlük yedeği
FinBERT (ProsusAI/finbert) İNGİLİZCE eğitilmiştir; Türkçe metni doğrudan ona vermek güvenilir sonuç vermez.
"""
import logging
import math
import time
from typing import Any, Dict, List, Optional, Sequence, Tuple

from services.finbert_service import FinBertService
from services.lexicon_service import LexiconAnalyzer
from services.text_utils import clean_text, detect_language

log = logging.getLogger("coinfo.sentiment")

_TR_LABEL = {"positive": "POZİTİF", "negative": "NEGATİF", "neutral": "NÖTR"}


def build_result(probs: Dict[str, float], *, language: str, engine: str, model: str, latency_ms: float, symbol: Optional[str]) -> Dict[str, Any]:
    """Olasılıklardan API sonucu üretir. score = 50 + 50·(P(pozitif) − P(negatif)) → 0-100 (ön yüzdeki duygu skoru ile aynı ölçek)."""
    label = max(("positive", "negative", "neutral"), key=lambda k: probs[k])
    score = int(math.floor(50 + 50 * (probs["positive"] - probs["negative"]) + 0.5))  # yarım yukarı yuvarlama
    return {
        "label": label,
        "label_tr": _TR_LABEL[label],
        "score": max(0, min(100, score)),
        "confidence": round(probs[label], 4),
        "probabilities": {k: round(probs[k], 4) for k in ("positive", "negative", "neutral")},
        "language": language,
        "engine": engine,
        "model": model,
        "latency_ms": round(latency_ms, 1),
        "symbol": symbol.upper() if symbol else None,
    }


class SentimentService:
    def __init__(self, finbert_model: str, tr_model: Optional[str] = None, device: str = "auto", max_length: int = 256,
                 cache_dir: Optional[str] = None, allow_fallback: bool = True):
        self.en = FinBertService(finbert_model, device, max_length, cache_dir)
        self.tr = FinBertService(tr_model, device, max_length, cache_dir) if tr_model else None
        self.lexicon = LexiconAnalyzer()
        self.allow_fallback = allow_fallback

    def startup(self) -> None:
        self.en.load()
        if self.tr:
            self.tr.load()

    def shutdown(self) -> None:
        self.en.shutdown()
        if self.tr:
            self.tr.shutdown()

    @property
    def ready(self) -> bool:
        return self.en.loaded

    # ------------------------------------------------------------------ analiz
    def analyze_many(self, items: Sequence[Tuple[str, Optional[str], str]]) -> List[Dict[str, Any]]:
        """items: (metin, sembol, dil['auto'|'tr'|'en']) → aynı sırada sonuç listesi."""
        t0 = time.perf_counter()
        prepared = []
        for text, symbol, lang in items:
            cleaned = clean_text(text) or text
            language = detect_language(text) if lang == "auto" else lang
            prepared.append((cleaned, symbol, language))

        # Motora göre grupla (toplu çıkarım için)
        groups: Dict[str, List[int]] = {}
        for i, (_, _, language) in enumerate(prepared):
            groups.setdefault(self._pick_engine(language), []).append(i)

        probs_by_idx: Dict[int, Dict[str, float]] = {}
        engine_by_idx: Dict[int, Tuple[str, str]] = {}
        for engine, idxs in groups.items():
            texts = [prepared[i][0] for i in idxs]
            used_engine, model_name, probs = self._run(engine, texts)
            for i, p in zip(idxs, probs):
                probs_by_idx[i] = p
                engine_by_idx[i] = (used_engine, model_name)

        per_item_ms = (time.perf_counter() - t0) * 1000 / max(1, len(prepared))
        return [
            build_result(probs_by_idx[i], language=prepared[i][2], engine=engine_by_idx[i][0], model=engine_by_idx[i][1],
                         latency_ms=per_item_ms, symbol=prepared[i][1])
            for i in range(len(prepared))
        ]

    def _pick_engine(self, language: str) -> str:
        if language == "tr" and self.tr and self.tr.loaded:
            return "finbert-tr"
        if language != "tr" and self.en.loaded:
            return "finbert"
        if not self.allow_fallback:
            raise RuntimeError(f"Bu dil için yüklü model yok (dil={language}) ve yedek analizör kapalı")
        return "lexicon"

    def _run(self, engine: str, texts: List[str]) -> Tuple[str, str, List[Dict[str, float]]]:
        try:
            if engine == "finbert":
                return "finbert", self.en.model_name, self.en.predict(texts)
            if engine == "finbert-tr":
                return "finbert-tr", self.tr.model_name, self.tr.predict(texts)  # type: ignore[union-attr]
        except Exception:
            log.exception("Model çıkarımı başarısız (%s) — yedek analizöre geçiliyor", engine)
            if not self.allow_fallback:
                raise
        if engine != "lexicon" and not self.allow_fallback:
            raise RuntimeError("Model yüklü değil ve yedek analizör kapalı")
        return "lexicon", self.lexicon.name, self.lexicon.predict(texts)

    # ------------------------------------------------------------------ durum
    def model_infos(self) -> List[Dict[str, Any]]:
        infos = [{"name": self.en.model_name, "engine": "finbert", "loaded": self.en.loaded, "device": self.en.device, "error": self.en.error}]
        if self.tr:
            infos.append({"name": self.tr.model_name, "engine": "finbert-tr", "loaded": self.tr.loaded, "device": self.tr.device, "error": self.tr.error})
        return infos
