"""Sosyal toplayıcı testleri (ağ ve model yok; sahte fetch + sahte duygu servisi). python tests/test_social.py"""
import json
import os
import sys
import time

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from services.sentiment_feed import SentimentFeed  # noqa: E402
from services.social_service import CHROME_UA, SocialCollector, SocialStore, parse_news_rss, parse_reddit, parse_reddit_atom, parse_gnews_tweets, parse_rss, parse_syndication, tag_text  # noqa: E402

import email.utils
NOW = time.time()


def reddit_body(n=5, start=0):
    kids = [{"data": {"id": f"p{start + i}", "title": f"Bitcoin ETF inflows are surging #{i} $BTC", "selftext": "Very bullish outlook for the week.",
                      "subreddit": "CryptoCurrency", "author": "u1", "created_utc": NOW - i, "permalink": f"/r/x/{i}", "score": 10, "num_comments": 2}}
            for i in range(n)]
    kids.append({"data": {"id": "stk", "title": "Sticky thread", "stickied": True, "created_utc": NOW}})
    kids.append({"data": {"id": "short", "title": "hi", "created_utc": NOW}})
    return json.dumps({"data": {"children": kids}})


RSS = """<?xml version="1.0"?><rss xmlns:dc="http://purl.org/dc/elements/1.1/"><channel>
<item><title>NVDA crushes earnings, guidance raised!</title><dc:creator>@chipguy</dc:creator><pubDate>@@DATE@@</pubDate><link>https://nitter.x/chipguy/status/111#m</link></item>
<item><title>no status link here at all</title><link>https://nitter.x/foo</link></item></channel></rss>""".replace("@@DATE@@", email.utils.formatdate(NOW, usegmt=True))


class FakeSent:
    def __init__(self, fail=False):
        self.fail, self.calls = fail, []

    def analyze_many(self, items):
        if self.fail:
            raise RuntimeError("model down")
        self.calls.append(items)
        return [{"label": "positive", "label_tr": "POZİTİF", "score": 80, "confidence": 0.9, "engine": "finbert", "language": "en", "latency_ms": 1, "symbol": s} for _, s, _ in items]


class Clk:
    def __init__(self):
        self.t = time.time()

    def __call__(self):
        return self.t

    def advance(self, s):
        self.t += s


def make(fetch, **kw):
    kw.setdefault("clock", Clk())
    kw.setdefault("twitter_handles", [])           # eski testler yalnızca Nitter yolunu dener
    kw.setdefault("sleep", lambda s_: None)
    c = SocialCollector(FakeSent(), SentimentFeed(), fetch=fetch, subreddits=["CryptoCurrency", "Bitcoin"], nitter=["https://nitter.x"], interval=60, **kw)
    return c


ATOM = """<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom">
<entry><author><name>/u/whale</name></author><category term="Bitcoin" label="r/Bitcoin"/><content type="html">&lt;p&gt;Long term holders keep accumulating and supply is tight now&lt;/p&gt; submitted by /u/whale [link]</content>
<id>t3_abc123</id><link href="https://www.reddit.com/r/Bitcoin/comments/abc123/x/"/><updated>@@ISO@@</updated><title>Bitcoin accumulation continues at record pace</title></entry>
<entry><id>t3_zzz</id><title>x</title></entry></feed>""".replace("@@ISO@@", time.strftime("%Y-%m-%dT%H:%M:%S+00:00", time.gmtime(NOW)))

NEWS = """<rss><channel>
<item><title>Bitcoin jumps as ETF demand surges - Reuters</title><link>https://news.google.com/rss/articles/AAA</link><pubDate>@@DATE@@</pubDate><source>Reuters</source><description>&lt;a href=x&gt;Bitcoin jumps&lt;/a&gt;</description></item>
<item><title>short</title><link>https://x/y</link></item></channel></rss>""".replace("@@DATE@@", email.utils.formatdate(NOW, usegmt=True))
CD = """<rss><channel><item><title>Ether staking yields climb to a new quarterly high</title><link>https://coindesk.com/a</link><guid>g1</guid><pubDate>@@DATE@@</pubDate><description>Staking rewards on Ethereum rose this week as validator demand stays strong.</description></item></channel></rss>""".replace("@@DATE@@", email.utils.formatdate(NOW, usegmt=True))


def test_tagging():
    assert tag_text("BTC to the moon! #bitcoin $ETH") == (["BTC", "ETH"], ["bitcoin"])
    assert tag_text("I love apple pie and the link in bio")[0] == []
    assert tag_text("Tesla deliveries miss, nvidia up")[0] == ["NVDA", "TSLA"]


def test_parsers():
    p = parse_reddit(reddit_body(3))
    assert len(p) == 3 and p[0]["source"] == "reddit" and p[0]["url"].startswith("https://www.reddit.com/r/")   # sticky + kısa atlandı
    t = parse_rss(RSS)
    assert len(t) == 1 and t[0]["id"] == "t_111" and t[0]["user"] == "@chipguy"


def test_cycle_and_dedupe(capsys=None):
    def fetch(url, timeout=None, ua=None, headers=None):
        if "reddit.com" in url:
            assert ua and "Chrome/124" in ua
            return reddit_body(5)
        if "search/rss" in url:
            return RSS
        raise OSError(url)
    c = make(fetch)
    st = c.run_once()
    assert st["sources"]["reddit"]["ok"] and st["sources"]["reddit"]["last_count"] == 5 and st["sources"]["twitter"]["last_count"] == 1
    assert len(c.store) == 6
    assert any("Reddit'ten 5 yeni canlı gönderi çekildi, FinBERT'e gönderiliyor..." in l["msg"] for l in c.logs)
    sc = c.store.scores()
    assert sc["symbols"]["BTC"]["n"] == 5 and sc["symbols"]["BTC"]["score"] == 80 and sc["symbols"]["NVDA"]["n"] == 1
    assert c.feed.get("BTC")["n"] == 5 and c.feed.get("MARKET")["n"] == 6
    c.clock.advance(61)
    c.run_once()                                  # aynı gönderiler → yeni yok
    assert len(c.store) == 6 and c.stats["reddit"]["last_count"] == 0
    assert [p["id"] for p in c.store.query("NVDA")] == ["t_111"] and len(c.store.query(source="reddit", limit=2)) == 2


def test_failures_are_isolated():
    def fetch(url, timeout=None, ua=None, headers=None):
        if "reddit.com" in url:
            e = OSError("HTTP 429"); e.code = 429
            raise e
        raise OSError("nitter down")
    c = make(fetch)
    st = c.run_once()
    assert st["sources"]["reddit"]["ok"] is False and st["sources"]["twitter"]["ok"] is False and len(c.store) == 0
    assert "Nitter" in st["sources"]["twitter"]["last_error"]
    assert c._backoff["reddit"] > c.clock()       # geri çekilme (backoff): hemen tekrar denenmez


def test_model_failure_does_not_mark_seen():
    calls = {"n": 0}

    def fetch(url, timeout=None, ua=None, headers=None):
        calls["n"] += 1
        return reddit_body(2) if "reddit.com" in url else (_ for _ in ()).throw(OSError("x"))
    c = make(fetch)
    c.sentiment = FakeSent(fail=True)
    c.run_once()
    assert len(c.store) == 0 and c.store.is_new("r_p0")     # model hatasında gönderi kaybolmaz, sonra yeniden denenir


def test_max_new_cap_prefers_tagged():
    def fetch(url, timeout=None, ua=None, headers=None):
        if "reddit.com" in url:
            kids = [{"data": {"id": f"n{i}", "title": f"Totally generic market chatter number {i}", "subreddit": "x", "author": "a", "created_utc": NOW - i}} for i in range(10)]
            kids.append({"data": {"id": "tag", "title": "Solana is flying today", "subreddit": "x", "author": "a", "created_utc": NOW - 999}})
            return json.dumps({"data": {"children": kids}})
        raise OSError("x")
    c = make(fetch, max_new=3)
    c.run_once()
    assert len(c.store) == 3 and "r_tag" in [p["id"] for p in c.store.query(limit=10)]




def test_parse_atom_and_news():
    a = parse_reddit_atom(ATOM)
    assert len(a) == 1 and a[0]["id"] == "r_abc123" and a[0]["author"] == "r/Bitcoin" and a[0]["user"] == "/u/whale" and "submitted by" not in a[0]["text"]
    n = parse_news_rss(NEWS, "Google News · Kripto")
    assert len(n) == 1 and n[0]["author"] == "Reuters" and n[0]["text"] == "Bitcoin jumps as ETF demand surges" and n[0]["source"] == "news"
    d = parse_news_rss(CD, "CoinDesk")
    assert d[0]["author"] == "CoinDesk" and "Staking rewards" in d[0]["text"]


def test_reddit_403_falls_back_to_rss_and_browser_headers():
    seen = []

    def fetch(url, timeout=None, ua=None, headers=None):
        seen.append((url, ua, dict(headers or {})))
        if "new.json" in url:
            e = OSError("HTTP Error 403: Blocked"); e.code = 403
            raise e
        if "new.rss" in url:
            return ATOM
        raise OSError(url)
    c = make(fetch)
    st = c.run_once()
    assert st["sources"]["reddit"]["ok"] and st["sources"]["reddit"]["transport"] == "rss" and c.store.is_new("r_abc123") is False
    first = seen[0]
    assert first[1] == CHROME_UA and "Chrome/124" in first[1]
    assert first[2]["Accept-Language"].startswith("en-US") and first[2]["Sec-Fetch-Mode"] == "navigate"
    assert any("Reddit aktarımı: RSS" in l["msg"] for l in c.logs)


def test_reddit_all_transports_down_but_news_keeps_feeding():
    def fetch(url, timeout=None, ua=None, headers=None):
        if "reddit.com" in url:
            e = OSError("HTTP Error 403"); e.code = 403
            raise e
        if "nitter" in url:
            raise OSError("nitter kapalı")
        if "news.google.com" in url:
            return NEWS
        if "coindesk" in url:
            return CD
        raise OSError(url)                                  # cointelegraph yanıt vermiyor
    c = make(fetch)
    st = c.run_once()
    assert st["sources"]["reddit"]["ok"] is False and st["sources"]["twitter"]["ok"] is False
    assert st["sources"]["news"]["ok"] is True and st["sources"]["news"]["last_count"] == 2   # 3 Google (aynı başlık → 1 kayıt) + CoinDesk
    posts = c.store.query(source="news")
    assert {p["author"] for p in posts} == {"Reuters", "CoinDesk"}
    assert c.feed.get("BTC") is not None and c.feed.get("MARKET")["n"] == 2
    assert any("Haber RSS'ten 2 yeni canlı gönderi çekildi, FinBERT'e gönderiliyor..." in l["msg"] for l in c.logs)


SYND = """<html><body><script id="__NEXT_DATA__" type="application/json">{"props":{"pageProps":{"timeline":{"entries":[
{"type":"tweet","content":{"tweet":{"id_str":"9001","full_text":"Bitcoin just crossed a new milestone, $BTC adoption keeps growing","created_at":"@@TW@@","user":{"screen_name":"Bitcoin"},"favorite_count":5,"retweet_count":2}}},
{"type":"tweet","content":{"tweet":{"id_str":"9002","text":"Binance lists a new token today","created_at":"@@TW@@","user":{"screen_name":"Binance"}}}},
{"type":"tweet","content":{"tweet":{"id_str":"9003","text":"short","created_at":"@@TW@@","user":{"screen_name":"Bitcoin"}}}}]}}}}</script></body></html>""".replace("@@TW@@", time.strftime("%a %b %d %H:%M:%S +0000 %Y", time.gmtime(NOW)))


def test_parse_syndication():
    t = parse_syndication(SYND, "Bitcoin")
    assert {x["id"] for x in t} == {"t_9001", "t_9002"} and t[0]["source"] == "twitter" and t[0]["author"] in ("@Bitcoin", "@Binance")
    assert abs(t[0]["created_at"] - NOW * 1000) < 2000


def test_twitter_syndication_when_nitter_down():
    seen = []

    def fetch(url, timeout=None, ua=None, headers=None):
        seen.append(url)
        if "syndication.twitter.com" in url:
            return SYND
        raise OSError("down")
    c = make(fetch, twitter_handles=["Bitcoin", "Binance", "ethereum", "CryptoNews", "CoinDesk"], handles_per_cycle=2)
    st = c.run_once()
    assert st["sources"]["twitter"]["ok"] and st["sources"]["twitter"]["transport"] == "syndication"
    assert st["sources"]["twitter"]["handles"][0] == "@Bitcoin" and len(c.store.query(source="twitter")) == 2
    tw = [u for u in seen if "timeline-profile" in u]
    assert tw == ["https://syndication.twitter.com/srv/timeline-profile/screen-name/Bitcoin", "https://syndication.twitter.com/srv/timeline-profile/screen-name/Binance"]
    c.clock.advance(200)                               # sıradaki hesaplar (dönüşümlü)
    c.run_once()
    assert [u for u in seen if "timeline-profile" in u][2].endswith("/ethereum")


def test_twitter_rsshub_fallback():
    def fetch(url, timeout=None, ua=None, headers=None):
        if "rsshub.example/twitter/user/CoinDesk" in url:
            return """<rss><channel><item><title>Bitcoin ETF flows hit weekly record</title><author>CoinDesk</author><link>https://x.com/CoinDesk/status/777</link><pubDate>%s</pubDate></item></channel></rss>""" % email.utils.formatdate(NOW, usegmt=True)
        raise OSError("down")
    c = make(fetch, twitter_handles=["CoinDesk"], rsshub=["https://rsshub.example"])
    st = c.run_once()
    p = c.store.query(source="twitter")
    assert st["sources"]["twitter"]["transport"] == "rsshub" and p[0]["id"] == "t_777" and p[0]["user"] == "CoinDesk"


def test_buffer_survives_429_and_feed_is_mixed_and_sorted():
    state = {"down": False}

    def fetch(url, timeout=None, ua=None, headers=None):
        if "reddit.com" in url:
            if state["down"]:
                e = OSError("HTTP 429"); e.code = 429
                raise e
            return reddit_body(5)
        if "syndication.twitter.com" in url:
            return SYND
        if "news.google.com" in url:
            return NEWS
        raise OSError(url)
    c = make(fetch, twitter_handles=["Bitcoin"])
    c.run_once()
    before = c.store.query(limit=50)
    assert {p["source"] for p in before} == {"reddit", "twitter", "news"}
    assert [p["created_at"] for p in before] == sorted([p["created_at"] for p in before], reverse=True)
    state["down"] = True
    c.clock.advance(61)
    st = c.run_once()
    assert st["sources"]["reddit"]["ok"] is False
    after = c.store.query(limit=50)
    assert len([p for p in after if p["source"] == "reddit"]) == 5            # 429'a rağmen Reddit kartları duruyor
    assert any("hafızadaki 5 Reddit gönderisi korunuyor" in l["msg"] for l in c.logs)
    c.clock.advance(500)
    c.run_once()
    assert len(c.store.query(source="reddit")) == 5


def test_reddit_cooldown_serves_memory():
    calls = {"reddit": 0}

    def fetch(url, timeout=None, ua=None, headers=None):
        if "reddit.com" in url:
            calls["reddit"] += 1
            return reddit_body(4)
        raise OSError("x")
    c = make(fetch)
    c.run_once()
    assert calls["reddit"] == 1 and len(c.store.query(source="reddit")) == 4
    for _ in range(3):                                  # 'Şimdi tara' art arda basılıyor
        c.clock.advance(5)
        st = c.run_once(force=True)
    assert calls["reddit"] == 1 and "reddit" in st["skipped"] and st["sources"]["reddit"]["served_from_memory"] == 3
    assert 0 < st["sources"]["reddit"]["cooldown_left_s"] <= 30
    assert any(l["msg"] == "[SOCIAL SCRAPER] Reddit için bekleme süresi dolmadı, hafızadaki veriler sunuluyor" for l in c.logs)
    assert len(c.store.query(source="reddit")) == 4     # veri yerinde
    c.clock.advance(30)                                  # süre doldu → yeniden istek
    c.run_once(force=True)
    assert calls["reddit"] == 2


def test_store_capacity_and_per_source_isolation():
    st = SocialStore(per_source=10)
    assert st.capacity >= 200
    st = SocialStore(per_source=100)
    for i in range(500):
        st.add({"id": f"t{i}", "source": "twitter", "symbols": [], "created_at": i, "engine": "x", "label": "neutral", "score": 50})
    for i in range(30):
        st.add({"id": f"r{i}", "source": "reddit", "symbols": [], "created_at": 10000 + i, "engine": "x", "label": "neutral", "score": 50})
    assert st.counts() == {"reddit": 30, "twitter": 100, "news": 0} and len(st) == 130     # Twitter taşması Reddit'i silmez


GNEWS_X = """<rss><channel>
<item><title>Whale Alert on X: "1,000 BTC transferred from unknown wallet to Binance" - X</title><link>https://news.google.com/rss/articles/XX1</link><guid>x1</guid><pubDate>@@DATE@@</pubDate><source url="https://x.com">X</source></item>
<item><title>Bitcoin jumps as ETF demand surges - Reuters</title><link>https://news.google.com/rss/articles/AAA</link><pubDate>@@DATE@@</pubDate><source url="https://reuters.com">Reuters</source></item></channel></rss>""".replace("@@DATE@@", email.utils.formatdate(NOW, usegmt=True))


def test_parse_syndication_errors_are_clear_not_jsondecode():
    for bad in ("", "<html>Rate limit exceeded</html>", "Rate limit exceeded", '<script id="__NEXT_DATA__" type="application/json">{oops</script>'):
        try:
            parse_syndication(bad, "Bitcoin")
            assert False, "hata bekleniyordu"
        except ValueError as exc:
            assert "Syndication" in str(exc) and type(exc).__name__ == "ValueError"


def test_parse_gnews_tweets_filters_plain_news():
    t = parse_gnews_tweets(GNEWS_X, "Google News · X kripto")
    assert len(t) == 1 and t[0]["source"] == "twitter" and t[0]["author"] == "Whale Alert" and t[0]["text"].startswith("1,000 BTC transferred")


def test_nitter_user_rss_mirror_rotation():
    seen = []

    def fetch(url, timeout=None, ua=None, headers=None):
        seen.append(url)
        if url.startswith("https://nitter.b/") and url.endswith("/Bitcoin/rss"):
            return """<rss xmlns:dc="http://purl.org/dc/elements/1.1/"><channel><item><title>Bitcoin hashrate hits all time high today</title><dc:creator>@Bitcoin</dc:creator><pubDate>%s</pubDate><link>https://nitter.b/Bitcoin/status/555#m</link></item></channel></rss>""" % email.utils.formatdate(NOW, usegmt=True)
        raise OSError("down")
    c = SocialCollector(FakeSent(), SentimentFeed(), fetch=fetch, subreddits=["Bitcoin"], nitter=["https://nitter.a", "https://nitter.b"], twitter_handles=["Bitcoin"],
                        news=False, interval=60, clock=Clk(), sleep=lambda s_: None)
    st = c.run_once()
    assert st["sources"]["twitter"]["transport"] == "nitter-rss" and c.store.query(source="twitter")[0]["id"] == "t_555"
    assert c._nitter_first == 1


def test_twitter_google_news_fallback_and_dead_transport_rest():
    calls = {"synd": 0}

    def fetch(url, timeout=None, ua=None, headers=None):
        if "syndication" in url:
            calls["synd"] += 1
            return "<html>Rate limit exceeded</html>"
        if "news.google.com" in url and "site:x.com" in url:
            return GNEWS_X
        raise OSError("down")
    c = SocialCollector(FakeSent(), SentimentFeed(), fetch=fetch, subreddits=[], nitter=[], twitter_handles=["Bitcoin", "Binance", "ethereum"],
                        rsshub=[], handles_per_cycle=3, news=False, interval=60, clock=Clk(), sleep=lambda s_: None)
    st = c.run_once()
    assert st["sources"]["twitter"]["ok"] and st["sources"]["twitter"]["transport"] == "gnews-x"
    assert c.store.query(source="twitter")[0]["author"] == "Whale Alert"
    n1 = calls["synd"]
    assert n1 == 6                                   # 3 hesap x 2 URL; 3 art arda hata → syndication dinlendirilir
    c.clock.advance(61)
    c.run_once()
    assert calls["synd"] == n1                       # dinlenme süresince tekrar dürtülmedi
    c.clock.advance(700)
    c.run_once()
    assert calls["synd"] > n1                        # süre bitince yeniden denenir


if __name__ == "__main__":
    for k, v in list(globals().items()):
        if k.startswith("test_"):
            v(); print("ok", k)
