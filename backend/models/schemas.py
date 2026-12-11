"""İstek / yanıt şemaları (Pydantic v2). Ön yüzdeki (React) alan adlarıyla uyumludur:
score 0-100 → Dashboard'daki "Duygu Skoru" kadranı, label_tr → POZİTİF / NEGATİF / NÖTR rozetleri."""
from enum import Enum
from typing import List, Literal, Optional, Union

from pydantic import BaseModel, ConfigDict, Field


class Language(str, Enum):
    auto = "auto"
    tr = "tr"
    en = "en"


Label = Literal["positive", "negative", "neutral"]
LabelTr = Literal["POZİTİF", "NEGATİF", "NÖTR"]
Engine = Literal["finbert", "finbert-tr", "lexicon"]


class AnalyzeRequest(BaseModel):
    model_config = ConfigDict(
        str_strip_whitespace=True,
        json_schema_extra={"example": {"text": "BTC bugün 75k'ya ulaşacak! Balinalar alım yapıyor 🚀", "symbol": "BTC", "language": "auto"}},
    )

    text: str = Field(..., min_length=1, max_length=2000, description="Analiz edilecek sosyal medya paylaşımı")
    symbol: Optional[str] = Field(None, max_length=12, pattern=r"^[A-Za-z0-9.\-]+$", description="İlgili varlık sembolü (BTC, NVDA ...)")
    language: Language = Field(Language.auto, description="auto: otomatik tespit")


class BatchItem(AnalyzeRequest):
    id: Optional[Union[str, int]] = Field(None, description="İsteğe bağlı kayıt kimliği (yanıtta aynen döner)")


class BatchRequest(BaseModel):
    items: List[BatchItem] = Field(..., min_length=1)


class Probabilities(BaseModel):
    positive: float
    negative: float
    neutral: float


class SentimentResult(BaseModel):
    label: Label
    label_tr: LabelTr
    score: int = Field(..., ge=0, le=100, description="0 (çok negatif) – 100 (çok pozitif); 50 = nötr")
    confidence: float = Field(..., ge=0, le=1, description="Seçilen etiketin olasılığı")
    probabilities: Probabilities
    language: Literal["tr", "en"]
    engine: Engine
    model: str
    latency_ms: float
    symbol: Optional[str] = None


class BatchResultItem(SentimentResult):
    id: Optional[Union[str, int]] = None


class BatchResponse(BaseModel):
    count: int
    total_latency_ms: float
    results: List[BatchResultItem]


class ModelInfo(BaseModel):
    name: str
    engine: Engine
    loaded: bool
    device: Optional[str] = None
    error: Optional[str] = None


class HealthResponse(BaseModel):
    status: Literal["ok", "degraded"]
    service: str
    version: str
    uptime_seconds: float
    models: List[ModelInfo]
    fallback_enabled: bool
