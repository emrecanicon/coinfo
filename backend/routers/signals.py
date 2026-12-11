import time

from fastapi import APIRouter, Depends, HTTPException, Request

from models.signals import SignalItem, SignalsResponse
from services.assets import BY_SYM
from services.signal_engine import SignalEngine

router = APIRouter(prefix="/api/signals", tags=["Sinyaller"])


def get_engine(request: Request) -> SignalEngine:
    return request.app.state.signals


@router.get("/latest", response_model=SignalsResponse, summary="Tüm varlıklar için güncel algoritmik sinyaller")
def latest(eng: SignalEngine = Depends(get_engine)):
    """Güven skoruna göre sıralı. Fiyat servisi tamamen yanıtsızsa 503 döner (ön yüz mock veriye düşer)."""
    sigs = eng.latest()
    if not sigs:
        raise HTTPException(status_code=503, detail="Canlı fiyat alınamadığı için sinyal üretilemedi.")
    return SignalsResponse(count=len(sigs), generated_at=int(time.time() * 1000),
                           sentiment_symbols=sum(1 for s in sigs if s["sentiment_score"] is not None), signals=sigs)


@router.get("/{symbol}", response_model=SignalItem, summary="Tek varlık için sinyal")
def one(symbol: str, eng: SignalEngine = Depends(get_engine)):
    sym = symbol.upper()
    if sym not in BY_SYM:
        raise HTTPException(status_code=404, detail=f"Takip edilmeyen sembol: {sym}")
    sig = eng.one(sym)
    if not sig:
        raise HTTPException(status_code=503, detail=f"{sym} için canlı fiyat alınamadı.")
    return sig
