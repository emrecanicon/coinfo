from typing import List

from fastapi import APIRouter, Depends, HTTPException, Request

from config import get_settings
from models.schemas import AnalyzeRequest, BatchRequest, BatchResponse, ModelInfo, SentimentResult
from routers.deps import get_sentiment_service
from services.sentiment_feed import SentimentFeed
from services.sentiment_service import SentimentService

router = APIRouter(prefix="/api/sentiment", tags=["Duygu Analizi"])


def _feed(request: Request) -> SentimentFeed:
    return request.app.state.feed


@router.post("/analyze", response_model=SentimentResult, summary="Tek paylaşımın duygu analizi")
def analyze(req: AnalyzeRequest, request: Request, svc: SentimentService = Depends(get_sentiment_service)) -> SentimentResult:
    """Metni FinBERT ile analiz eder. `score` 0-100 (50 = nötr), `confidence` seçilen etiketin olasılığıdır.
    Endpoint senkron (def) tanımlıdır: FastAPI bunu thread havuzunda çalıştırır, böylece model çıkarımı olay döngüsünü bloklamaz."""
    try:
        res = svc.analyze_many([(req.text, req.symbol, req.language.value)])[0]
        _feed(request).record(res.get("symbol"), res["score"], res["engine"])
        return res
    except RuntimeError as exc:
        raise HTTPException(status_code=503, detail=str(exc))


@router.post("/batch", response_model=BatchResponse, summary="Toplu duygu analizi")
def analyze_batch(req: BatchRequest, request: Request, svc: SentimentService = Depends(get_sentiment_service)) -> BatchResponse:
    """Birden çok paylaşımı tek istekte analiz eder (Celery işçileri ve ön yüz akışı için). Sınır: COINFO_BATCH_LIMIT."""
    limit = get_settings().batch_limit
    if len(req.items) > limit:
        raise HTTPException(status_code=422, detail=f"En fazla {limit} öğe gönderilebilir (gönderilen: {len(req.items)}).")
    try:
        results = svc.analyze_many([(i.text, i.symbol, i.language.value) for i in req.items])
    except RuntimeError as exc:
        raise HTTPException(status_code=503, detail=str(exc))
    feed = _feed(request)
    for r in results:
        feed.record(r.get("symbol"), r["score"], r["engine"])
    out = [{**r, "id": item.id} for r, item in zip(results, req.items)]
    return BatchResponse(count=len(out), total_latency_ms=round(sum(r["latency_ms"] for r in results), 1), results=out)


@router.get("/models", response_model=List[ModelInfo], summary="Yüklü modeller")
def models(svc: SentimentService = Depends(get_sentiment_service)):
    return svc.model_infos()


@router.get("/scores", summary="Sembol başına güncel duygu skoru (sinyal motorunun kullandığı havuz)")
def scores(request: Request):
    return {"symbols": _feed(request).snapshot()}
