"""COINFO backend — ayarlar. Değerler ortam değişkenlerinden veya .env dosyasından (COINFO_ öneki) okunur."""
from functools import lru_cache
from typing import List, Optional

from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", env_prefix="COINFO_", extra="ignore")

    app_name: str = "COINFO API"
    app_version: str = "0.1.0"

    finbert_model: str = "ProsusAI/finbert"
    tr_model: Optional[str] = None
    device: str = "auto"
    max_length: int = 256
    batch_limit: int = 64
    load_model_on_startup: bool = True
    allow_lexicon_fallback: bool = True
    hf_cache_dir: Optional[str] = None

    crypto_ttl: float = 10.0   # kripto fiyat önbelleği (sn)
    stock_ttl: float = 60.0    # hisse fiyat önbelleği (sn)

    # Sosyal medya toplayıcı (Reddit .json + Twitter/X Nitter RSS)
    social_enabled: bool = True
    social_interval: float = 60.0
    social_max_new: int = 40
    reddit_subreddits: str = "CryptoCurrency,Bitcoin,ethereum,CryptoMarkets,wallstreetbets,stocks"
    reddit_user_agent: str = ""   # boşsa Chrome 124 tarayıcı kimliği
    social_news_enabled: bool = True   # Google News + CoinDesk + CoinTelegraph RSS (Nitter can simidi)
    # Nitter örnekleri sık kapanır; çalışan bir örnek bulup buraya yaz (virgülle ayır)
    nitter_instances: str = "https://nitter.privacydev.net,https://nitter.poast.org,https://nitter.lucabased.xyz,https://nitter.spaceint.fr"
    # Nitter çökünce Twitter/X için alternatif: Syndication zaman tüneli (hesap başına) + RSSHub köprüsü
    twitter_handles: str = "Bitcoin,Binance,ethereum,CryptoNews,CoinDesk"
    rsshub_instances: str = "https://rsshub.app"      # çoğu RSSHub örneği X anahtarı ister; çalışmazsa atlanır
    twitter_handles_per_cycle: int = 3
    # Bekleme süreleri (sn): süre dolmadan 'Şimdi tara' gelirse hafızadaki veri sunulur, kaynağa istek atılmaz
    reddit_cooldown: float = 30.0
    twitter_cooldown: float = 30.0
    news_cooldown: float = 20.0
    social_buffer_per_source: int = 300               # kaynak başına hafıza (toplam >= 200 garantili)
    sentiment_window: float = 21600.0   # sinyal motorunun duygu penceresi (sn)

    cors_origins: str = "http://localhost,http://127.0.0.1"

    @property
    def cors_origin_list(self) -> List[str]:
        return [o.strip() for o in self.cors_origins.split(",") if o.strip()]


@lru_cache
def get_settings() -> Settings:
    return Settings()
