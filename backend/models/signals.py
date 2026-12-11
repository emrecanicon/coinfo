from typing import List, Optional

from pydantic import BaseModel


class SignalItem(BaseModel):
    symbol: str
    name: Optional[str] = None
    kind: str
    signal: str                      # GÜÇLÜ AL | AL | NÖTR | SAT | GÜÇLÜ SAT
    confidence: int                  # %
    composite: float
    price: float
    change_pct: float
    target_price: Optional[float] = None
    stop_loss: Optional[float] = None
    risk_reward: Optional[float] = None
    horizon: str
    sentiment_score: Optional[float] = None
    sentiment_n: int = 0
    sentiment_engine: Optional[str] = None
    price_source: Optional[str] = None
    volume_usd: Optional[float] = None
    reasons: List[str]
    generated_at: int


class SignalsResponse(BaseModel):
    count: int
    generated_at: int
    sentiment_symbols: int           # duygu verisi bulunan sembol sayısı
    signals: List[SignalItem]
