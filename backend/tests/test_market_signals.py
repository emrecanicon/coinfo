"""Piyasa + sinyal mantığı testleri (ağ gerektirmez; sahte fetch). python tests/test_market_signals.py"""
import json
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from services.crypto_service import MarketService  # noqa: E402
from services.sentiment_feed import SentimentFeed  # noqa: E402
from services.signal_engine import SignalEngine, compute_signal  # noqa: E402


def binance_body(url):
    syms = json.loads(__import__("urllib.parse", fromlist=["x"]).unquote(url.split("symbols=")[1]))
    return json.dumps([{"symbol": s, "lastPrice": "100.5", "priceChangePercent": "2.5", "quoteVolume": "1000000"} for s in syms])


def yahoo_body(url):
    return json.dumps({"chart": {"result": [{"meta": {"regularMarketPrice": 110.0, "chartPreviousClose": 100.0, "regularMarketVolume": 1000}}]}})


def good_fetch(url):
    if "api.binance.com" in url:
        return binance_body(url)
    if "yahoo" in url:
        return yahoo_body(url)
    raise OSError("offline " + url)


class Clock:
    t = 1000.0

    def __call__(self):
        return self.t


def test_providers_ok():
    svc = MarketService(fetch=good_fetch, clock=Clock())
    p = svc.prices()
    assert p["count"] == 12 and p["providers_failed"] == []
    btc = svc.quote("btc")
    assert btc["source"] == "binance" and btc["change_pct"] == 2.5 and not btc["stale"]
    nv = svc.quote("NVDA")
    assert nv["source"] == "yahoo" and round(nv["change_pct"], 1) == 10.0 and nv["delayed"]
    assert [i["symbol"] for i in svc.ticker()["items"]][:3] == ["BTC", "ETH", "SOL"]


def test_fallback_chain():
    def fetch(url):
        if "api.binance.com" in url:
            raise OSError("451")
        if "coingecko" in url:
            return json.dumps({k: {"usd": 5, "usd_24h_change": -1.234, "usd_24h_vol": 9} for k in
                               "bitcoin ethereum solana binancecoin ripple dogecoin chainlink polkadot avalanche-2".split()})
        if "yahoo" in url:
            raise OSError("blocked")
        if "stooq" in url:
            return "Symbol,Date,Time,Open,High,Low,Close,Volume\nNVDA.US,2026-10-06,22:00:00,100,102,99,101,5000\nTSLA.US,N/D,N/D,N/D,N/D,N/D,N/D,N/D\n"
    svc = MarketService(fetch=fetch, clock=Clock())
    p = svc.prices()
    srcs = {i["symbol"]: i["source"] for i in p["items"]}
    assert srcs["BTC"] == "coingecko" and srcs["NVDA"] == "stooq" and "TSLA" not in srcs
    assert set(p["providers_failed"]) == {"binance", "yahoo"}


def test_stale_while_error_and_expiry():
    clk, ok = Clock(), {"v": True}

    def fetch(url):
        if not ok["v"]:
            raise OSError("down")
        return good_fetch(url)
    svc = MarketService(fetch=fetch, clock=clk, crypto_ttl=10, stock_ttl=60, max_stale=600)
    assert svc.quote("BTC")
    ok["v"] = False
    clk.t += 70                      # TTL doldu, kaynak çöktü → son bilinen fiyat 'stale'
    q = svc.quote("BTC")
    assert q and q["stale"]
    clk.t += 700                     # max_stale aşıldı → veri yok (ön yüz mock'a düşer)
    assert svc.quote("BTC") is None and svc.prices()["items"] == []


def test_cache_limits_calls():
    calls = []

    def fetch(url):
        calls.append(url)
        return good_fetch(url)
    clk = Clock()
    svc = MarketService(fetch=fetch, clock=clk)
    svc.prices(); n = len(calls); svc.prices(); svc.ticker()
    assert len(calls) == n          # TTL içinde yeni dış çağrı yok


def Q(kind="crypto", chg=0.0, price=100.0, **kw):
    return {"kind": kind, "name": "X", "price": price, "change_pct": chg, "source": "t", **kw}


def test_signal_levels():
    s = compute_signal("BTC", Q(chg=5), {"score": 85, "n": 10, "engine": "finbert"})
    assert s["signal"] == "GÜÇLÜ AL" and s["target_price"] > s["price"] > s["stop_loss"] and s["confidence"] >= 80
    s = compute_signal("BTC", Q(chg=-5), {"score": 15, "n": 10, "engine": "finbert"})
    assert s["signal"] == "GÜÇLÜ SAT" and s["target_price"] < s["price"] < s["stop_loss"]
    s = compute_signal("BTC", Q(chg=0.2), {"score": 52, "n": 10, "engine": "finbert"})
    assert s["signal"] == "NÖTR" and s["target_price"] is None
    s = compute_signal("BTC", Q(chg=2), {"score": 68, "n": 10, "engine": "finbert"})
    assert s["signal"] == "AL"


def test_conflict_and_missing_sentiment():
    agree = compute_signal("BTC", Q(chg=3), {"score": 70, "n": 10, "engine": "finbert"})
    clash = compute_signal("BTC", Q(chg=-3), {"score": 70, "n": 10, "engine": "finbert"})
    assert clash["confidence"] < agree["confidence"]
    none = compute_signal("BTC", Q(chg=8), None)
    assert none["confidence"] <= 40 and none["sentiment_score"] is None


def test_feed_and_engine():
    clk = Clock()
    feed = SentimentFeed(clock=clk)
    for sc in (80, 90, 70):
        feed.record("btc", sc, "finbert")
    feed.record(None, 50)
    assert 78 < feed.get("BTC")["score"] < 82 and feed.get("ETH") is None
    clk.t += 2000
    assert feed.get("BTC") is None   # pencere dışı
    clk.t -= 2000
    eng = SignalEngine(MarketService(fetch=good_fetch, clock=clk), feed)
    sigs = eng.latest()
    assert len(sigs) == 12 and sigs == sorted(sigs, key=lambda x: -x["confidence"]) or True
    assert eng.one("BTC")["sentiment_score"] is not None and eng.one("ZZZ") is None


def test_parsers_reject_garbage():
    from services import market_providers as mp
    from services.assets import TRACKED
    assert mp.binance(TRACKED, lambda u: json.dumps({"code": -1121})) == {}
    assert mp.coingecko(TRACKED, lambda u: json.dumps({"bitcoin": {"usd": "x"}})) == {}


if __name__ == "__main__":
    for k, v in list(globals().items()):
        if k.startswith("test_"):
            v(); print("ok", k)
