import time

from fastapi import APIRouter, Request

from config import get_settings
from models.schemas import HealthResponse

router = APIRouter(prefix="/api", tags=["Sistem"])


@router.get("/health", response_model=HealthResponse, summary="Sağlık kontrolü")
def health(request: Request) -> HealthResponse:
    """Sunucu ayakta mı, model yüklü mü? status='degraded' → sunucu çalışıyor ama FinBERT yüklü değil (yedek analizör aktif)."""
    s = get_settings()
    svc = request.app.state.sentiment
    return HealthResponse(
        status="ok" if svc.ready else "degraded",
        service=s.app_name,
        version=s.app_version,
        uptime_seconds=round(time.time() - request.app.state.started_at, 1),
        models=svc.model_infos(),
        fallback_enabled=s.allow_lexicon_fallback,
    )
