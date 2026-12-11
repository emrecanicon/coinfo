from fastapi import APIRouter, Depends, HTTPException, Request

from models.market import PricesResponse, TickerResponse
from services.crypto_service import MarketService

router = APIRouter(prefix="/api/market", tags=["Piyasa"])


def get_market(request: Request) -> MarketService:
    return request.app.state.market


@router.get("/prices", response_model=PricesResponse, summary="Takip edilen tüm varlıkların canlı fiyatı")
def prices(svc: MarketService = Depends(get_market)):
    """USD fiyat, 24s değişim (%) ve hacim. Sağlayıcıların hiçbiri yanıt vermezse (ve önbellek de boşsa) 503 döner."""
    data = svc.prices()
    if not data["items"]:
        raise HTTPException(status_code=503, detail="Canlı fiyat servisine ulaşılamıyor (Binance/CoinGecko/Yahoo/Stooq).")
    return data


@router.get("/ticker", response_model=TickerResponse, summary="Üst kayan bant için kısa fiyat listesi")
def ticker(svc: MarketService = Depends(get_market)):
    data = svc.ticker()
    if not data["items"]:
        raise HTTPException(status_code=503, detail="Canlı fiyat servisine ulaşılamıyor.")
    return data
