"""Hugging Face sekans sınıflandırma modeli (FinBERT ve benzeri) için ince sarmalayıcı.

- torch / transformers İÇERİDE ve tembel (lazy) içe aktarılır: kütüphaneler kurulu değilse sunucu yine açılır (yedek analizörle).
- Model bir kez yüklenir (sunucu açılışında), tahminler kilitle (Lock) seri çalıştırılır; toplu (batch) tahmin desteklenir.
"""
import logging
import threading
from typing import Dict, List, Optional

log = logging.getLogger("coinfo.finbert")

_ALIASES = {
    "positive": "positive", "pos": "positive", "olumlu": "positive",
    "negative": "negative", "neg": "negative", "olumsuz": "negative",
    "neutral": "neutral", "neu": "neutral", "nötr": "neutral", "notr": "neutral",
}


class FinBertService:
    def __init__(self, model_name: str, device: str = "auto", max_length: int = 256, cache_dir: Optional[str] = None):
        self.model_name = model_name
        self.requested_device = device
        self.max_length = max_length
        self.cache_dir = cache_dir or None
        self.device: Optional[str] = None
        self.loaded = False
        self.error: Optional[str] = None
        self._tok = None
        self._model = None
        self._torch = None
        self._id2label: Dict[int, str] = {}
        self._lock = threading.Lock()

    # ------------------------------------------------------------------ yükleme
    def load(self) -> bool:
        """Modeli indirir (ilk seferde) ve belleğe alır. Başarısızlıkta False döner ve `error` alanını doldurur."""
        try:
            import torch
            from transformers import AutoModelForSequenceClassification, AutoTokenizer
        except ImportError as exc:  # torch/transformers kurulu değil
            self.error = f"Kütüphane eksik: {exc.name}. 'pip install -r requirements.txt' çalıştırın."
            log.warning(self.error)
            return False
        try:
            self._torch = torch
            dev = self.requested_device
            if dev == "auto":
                dev = "cuda" if torch.cuda.is_available() else "cpu"
            log.info("Model yükleniyor: %s (cihaz=%s). İlk çalıştırmada indirme birkaç dakika sürebilir.", self.model_name, dev)
            kw = {"cache_dir": self.cache_dir} if self.cache_dir else {}
            self._tok = AutoTokenizer.from_pretrained(self.model_name, **kw)
            model = AutoModelForSequenceClassification.from_pretrained(self.model_name, **kw)
            model.to(dev).eval()
            self._model = model
            self.device = dev
            self._id2label = self._map_labels(model.config.id2label)
            self.predict(["warm up"])  # ilk çağrı gecikmesini açılışta ödeyelim
            self.loaded = True
            self.error = None
            log.info("Model hazır: %s | etiketler=%s", self.model_name, self._id2label)
            return True
        except Exception as exc:  # ağ yok, disk dolu, bilinmeyen etiket vb.
            self.error = f"{type(exc).__name__}: {exc}"
            self.loaded = False
            log.exception("Model yüklenemedi: %s", self.model_name)
            return False

    @staticmethod
    def _map_labels(id2label: Dict) -> Dict[int, str]:
        out: Dict[int, str] = {}
        for idx, name in id2label.items():
            key = _ALIASES.get(str(name).strip().lower())
            if key is None:
                raise ValueError(
                    f"Bilinmeyen model etiketi '{name}'. Bu model positive/negative/neutral etiketleri vermiyor; "
                    "services/finbert_service.py içindeki _ALIASES tablosuna ekleyin."
                )
            out[int(idx)] = key
        return out

    # ------------------------------------------------------------------ tahmin
    def predict(self, texts: List[str]) -> List[Dict[str, float]]:
        """Her metin için {'positive','negative','neutral'} olasılıkları döner (toplam = 1)."""
        if self._model is None:
            raise RuntimeError("Model yüklü değil")
        torch = self._torch
        with self._lock, torch.inference_mode():
            enc = self._tok(texts, padding=True, truncation=True, max_length=self.max_length, return_tensors="pt")
            enc = {k: v.to(self.device) for k, v in enc.items()}
            logits = self._model(**enc).logits
            probs = torch.softmax(logits, dim=-1).cpu().tolist()
        results = []
        for row in probs:
            d = {"positive": 0.0, "negative": 0.0, "neutral": 0.0}
            for idx, p in enumerate(row):
                d[self._id2label[idx]] = float(p)
            results.append(d)
        return results

    def shutdown(self) -> None:
        self._model = None
        self._tok = None
        self.loaded = False
