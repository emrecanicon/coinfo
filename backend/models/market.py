from typing import List, Optional

from pydantic import BaseModel


class PriceItem(BaseModel):
    symbol: str
    name: str
    kind: str
    price: float
    change_pct: float
    volume_usd: Optional[float] = None
    source: str
    updated_at: int
    stale: bool = False
    delayed: bool = False


class PricesResponse(BaseModel):
    count: int
    tracked: int
    updated_at: int
    providers_failed: List[str]
    items: List[PriceItem]


class TickerItem(BaseModel):
    symbol: str
    price: float
    change_pct: float
    stale: bool = False


class TickerResponse(BaseModel):
    count: int
    updated_at: int
    items: List[TickerItem]
