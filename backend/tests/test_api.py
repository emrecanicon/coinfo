"""Uç nokta testleri (FastAPI + httpx kurulu olmalı):  python -m pytest tests -q
Model indirilmeden çalışır: COINFO_LOAD_MODEL_ON_STARTUP=false → yedek analizör."""
import os

os.environ["COINFO_LOAD_MODEL_ON_STARTUP"] = "false"

from fastapi.testclient import TestClient  # noqa: E402

from main import app  # noqa: E402


def test_health_and_analyze():
    with TestClient(app) as c:
        h = c.get("/api/health").json()
        assert h["status"] == "degraded" and h["models"][0]["loaded"] is False
        r = c.post("/api/sentiment/analyze", json={"text": "BTC bullish breakout 🚀", "symbol": "btc"})
        assert r.status_code == 200
        j = r.json()
        assert j["label"] == "positive" and j["engine"] == "lexicon" and j["symbol"] == "BTC"
        assert c.post("/api/sentiment/analyze", json={"text": "  "}).status_code == 422
        b = c.post("/api/sentiment/batch", json={"items": [{"id": 1, "text": "crash"}, {"id": "b", "text": "rally"}]}).json()
        assert b["count"] == 2 and b["results"][0]["id"] == 1 and b["results"][1]["label"] == "positive"
        assert c.post("/api/sentiment/batch", json={"items": [{"text": "x"}] * 65}).status_code == 422


def test_cors_preflight():
    with TestClient(app) as c:
        r = c.options("/api/sentiment/analyze", headers={"Origin": "http://localhost", "Access-Control-Request-Method": "POST", "Access-Control-Request-Headers": "content-type"})
        assert r.headers.get("access-control-allow-origin") == "http://localhost"
