"""Takip edilen varlıklar ve her veri sağlayıcısındaki karşılık kodları (ön yüzdeki ASSETS listesiyle aynı semboller)."""
from dataclasses import dataclass
from typing import Dict, List, Optional


@dataclass(frozen=True)
class Asset:
    sym: str
    name: str
    kind: str                      # "crypto" | "stock"
    binance: Optional[str] = None  # Binance spot sembolü (USDT paritesi)
    coingecko: Optional[str] = None
    yahoo: Optional[str] = None
    stooq: Optional[str] = None


TRACKED: List[Asset] = [
    Asset("BTC", "Bitcoin", "crypto", "BTCUSDT", "bitcoin"),
    Asset("ETH", "Ethereum", "crypto", "ETHUSDT", "ethereum"),
    Asset("SOL", "Solana", "crypto", "SOLUSDT", "solana"),
    Asset("BNB", "BNB", "crypto", "BNBUSDT", "binancecoin"),
    Asset("XRP", "XRP", "crypto", "XRPUSDT", "ripple"),
    Asset("DOGE", "Dogecoin", "crypto", "DOGEUSDT", "dogecoin"),
    Asset("LINK", "Chainlink", "crypto", "LINKUSDT", "chainlink"),
    Asset("DOT", "Polkadot", "crypto", "DOTUSDT", "polkadot"),
    Asset("AVAX", "Avalanche", "crypto", "AVAXUSDT", "avalanche-2"),
    Asset("NVDA", "NVIDIA", "stock", yahoo="NVDA", stooq="nvda.us"),
    Asset("TSLA", "Tesla", "stock", yahoo="TSLA", stooq="tsla.us"),
    Asset("AAPL", "Apple", "stock", yahoo="AAPL", stooq="aapl.us"),
]

BY_SYM: Dict[str, Asset] = {a.sym: a for a in TRACKED}
# Üst bant (ticker) sırası: önce ana kripto varlıklar, sonra hisseler
TICKER_ORDER = ["BTC", "ETH", "SOL", "BNB", "XRP", "NVDA", "TSLA", "AAPL", "DOGE", "LINK", "AVAX", "DOT"]
