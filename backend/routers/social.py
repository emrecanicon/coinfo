import time
from typing import Optional

from pydantic import BaseModel

from fastapi import APIRouter, HTTPException, Query, Request

class Control(BaseModel):
    action: str   # "pause" | "resume"


router = APIRouter(prefix="/api/social", tags=["Sosyal Medya (canlı)"])


def _c(request: Request):
    c = getattr(request.app.state, "social", None)
    if c is None:
        raise HTTPException(status_code=503, detail="Sosyal toplayıcı kapalı (COINFO_SOCIAL_ENABLED=false).")
    return c


@router.get("/feed", summary="Bellek havuzundaki gerçek gönderiler: Reddit + Twitter + Haber, tarih sırasıyla harmanlanmış")
def feed(request: Request, symbol: Optional[str] = Query(None, description="BTC, ETH, NVDA ..."),
         source: Optional[str] = Query(None, pattern="^(reddit|twitter|news)$"), limit: int = Query(40, ge=1, le=200),
         since: int = Query(0, description="ms zaman damgası; bundan yeni gönderiler")):
    """Her zaman havuzdan okur (ağa gitmez): bir kaynak 429/bağlantı hatası alsa bile önceki gönderiler listeden DÜŞMEZ.
    Kaynak filtresi yoksa üç kaynak created_at'e göre tek listede harmanlanır (en yeni önce)."""
    c = _c(request)
    items = c.store.query(symbol, source, limit, since)
    return {"count": len(items), "total_stored": len(c.store), "updated_at": int(time.time() * 1000),
            "by_source": c.store.counts(), "items": items}


@router.get("/scores", summary="Sembol başına gerçek gönderilerden hesaplanan ortalama duygu skoru")
def scores(request: Request, window_minutes: int = Query(360, ge=5, le=1440)):
    return _c(request).store.scores(window_minutes * 60.0)


@router.get("/status", summary="Toplayıcı durumu + son terminal günlükleri")
def status(request: Request):
    return _c(request).status()


@router.post("/refresh", summary="'Şimdi tara': bekleme süresi dolan kaynakları çeker, dolmayanlar için hafızadaki veriyi sunar")
def refresh(request: Request):
    """Reddit için en az 30 sn bekleme vardır (Twitter 30 sn, Haber 20 sn). Süre dolmadan gelen istekte Reddit'e HTTP isteği atılmaz;
    terminale '[SOCIAL SCRAPER] Reddit için bekleme süresi dolmadı, hafızadaki veriler sunuluyor' yazılır ve mevcut havuz hemen döner.
    Yanıttaki `skipped` hangi kaynakların hafızadan sunulduğunu, `throttled` ise bu turda hiçbir kaynağın çekilmediğini gösterir."""
    c = _c(request)
    st = c.run_once(force=True)
    enabled = [k for k, v in st["sources"].items() if v["enabled"]]
    return {**st, "throttled": bool(enabled) and all(k in st["skipped"] for k in enabled), "served_from_memory": st["skipped"]}


@router.post("/control", summary="Toplamayı duraklat / sürdür (Yönetici Paneli acil durdurma)")
def control(body: Control, request: Request):
    """UYARI: kimlik doğrulaması YOK (yerel geliştirme). Üretimde JWT + admin rolü zorunlu olmalıdır."""
    c = _c(request)
    if body.action == "pause":
        c.pause()
    elif body.action == "resume":
        c.resume()
    else:
        raise HTTPException(status_code=422, detail="action: pause | resume")
    return c.status()
