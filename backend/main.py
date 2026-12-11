"""COINFO — FastAPI uygulaması.

Çalıştırma (backend klasöründe):
    uvicorn main:app --reload --host 127.0.0.1 --port 8000
Etkileşimli dokümantasyon: http://localhost:8000/docs
"""
import logging
import time
from contextlib import asynccontextmanager

import uvicorn
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from starlette.concurrency import run_in_threadpool

from config import get_settings
from routers import health, market, sentiment, signals, social
from services.crypto_service import MarketService
from services.sentiment_feed import SentimentFeed
from services.sentiment_service import SentimentService
from services.signal_engine import SignalEngine
from services.social_service import SocialCollector, SocialStore

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)-8s %(name)s: %(message)s")
log = logging.getLogger("coinfo")


@asynccontextmanager
async def lifespan(app: FastAPI):
    s = get_settings()
    svc = SentimentService(
        finbert_model=s.finbert_model, tr_model=s.tr_model or None, device=s.device,
        max_length=s.max_length, cache_dir=s.hf_cache_dir or None, allow_fallback=s.allow_lexicon_fallback,
    )
    app.state.sentiment = svc
    app.state.started_at = time.time()
    app.state.feed = SentimentFeed(window=s.sentiment_window, max_items=300)
    app.state.market = MarketService(crypto_ttl=s.crypto_ttl, stock_ttl=s.stock_ttl)
    app.state.signals = SignalEngine(app.state.market, app.state.feed)
    if s.load_model_on_startup:
        await run_in_threadpool(svc.startup)  # model yüklemesi olay döngüsünü bloklamasın
        if not svc.ready:
            log.warning("FinBERT yüklenemedi — yedek analizör (sözlük) ile devam ediliyor. Ayrıntı: GET /api/health")
    else:
        log.info("COINFO_LOAD_MODEL_ON_STARTUP=false → model yüklenmedi, yedek analizör aktif")
    if s.social_enabled:
        coll = SocialCollector(svc, app.state.feed, store=SocialStore(per_source=s.social_buffer_per_source),
                               subreddits=s.reddit_subreddits.split(","), nitter=s.nitter_instances.split(","), news=s.social_news_enabled,
                               interval=s.social_interval, max_new=s.social_max_new, reddit_ua=s.reddit_user_agent,
                               twitter_handles=s.twitter_handles.split(","), rsshub=s.rsshub_instances.split(","),
                               handles_per_cycle=s.twitter_handles_per_cycle,
                               cooldowns={"reddit": s.reddit_cooldown, "twitter": s.twitter_cooldown, "news": s.news_cooldown})
        app.state.social = coll
        coll.start()                      # arka plan iş parçacığı: Reddit/X → FinBERT → akış
    else:
        app.state.social = None
    log.info("COINFO API hazır → http://localhost:8000/docs")
    yield
    if getattr(app.state, "social", None):
        app.state.social.stop()
    svc.shutdown()


def create_app() -> FastAPI:
    s = get_settings()
    app = FastAPI(
        title=s.app_name, version=s.app_version, lifespan=lifespan,
        description="COINFO: sosyal medya finansal duygu analizi (FinBERT) ve sinyal altyapısı.",
    )
    # CORS: PHP ön yüz http://localhost (XAMPP, 80. port) üzerinden bu API'yi (8000. port) çağırır.
    app.add_middleware(
        CORSMiddleware,
        allow_origins=s.cors_origin_list,
        allow_origin_regex=r"^https?://(localhost|127\.0\.0\.1)(:\d+)?$",
        allow_credentials=False,
        allow_methods=["*"],
        allow_headers=["*"],
    )
    app.include_router(health.router)
    app.include_router(sentiment.router)
    app.include_router(market.router)
    app.include_router(signals.router)
    app.include_router(social.router)

    @app.get("/", include_in_schema=False)
    def root():
        return {"service": s.app_name, "docs": "/docs", "health": "/api/health"}

    return app


app = create_app()

if __name__ == "__main__":
    uvicorn.run("main:app", host="127.0.0.1", port=8000, reload=True)
