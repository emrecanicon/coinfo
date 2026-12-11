"""Canlı sosyal medya toplama servisi: Reddit (.json/.rss) + Haber RSS + Twitter/X (Nitter RSS / Syndication / RSSHub / Google News) → FinBERT → bellek içi havuz.

Akış
  1) Reddit  : https://www.reddit.com/r/A+B+C/new.json  → 403/engel olursa .rss (Atom) beslemesine, sonra alt-reddit'leri tek tek .rss'e geçer.
               İstekler tam bir Chrome tarayıcı kimliği (User-Agent + Accept-Language + Sec-Fetch-*) ile yapılır.
  2) Haber   : CAN SİMİDİ — Google News (kripto/hisse) + CoinDesk + CoinTelegraph RSS. Nitter çalışmasa da akış sıfırda kalmaz.
  3) Twitter : X'in ücretsiz resmî API'si yoktur. Sıra: (a) Nitter aynalarında hesap RSS'i, (b) Twitter Syndication timeline-profile,
               (c) RSSHub köprüsü, (d) Nitter arama RSS'i, (e) Google News RSS'te "site:x.com" aramaları. Çöken aktarım 10 dk dinlendirilir.
               Hiçbiri çalışmazsa kaynak "çalışmıyor" raporlanır ve SAHTE tweet ÜRETİLMEZ.
  *) HAFIZA   : Çekilen tüm gönderiler kaynak başına ayrı bir halka tamponda (SocialStore) tutulur; bir kaynak 429/bağlantı hatası
               alsa da eski gönderiler SİLİNMEZ. /api/social/feed her zaman Reddit + Twitter + Haber'i tarih sırasıyla harmanlar.
  *) BEKLEME : Her kaynak için en az N sn (Reddit: 30 sn) bekleme süresi vardır. Süre dolmadan "Şimdi tara" gelirse ağa gidilmez,
               hafızadaki veri sunulur: [SOCIAL SCRAPER] Reddit için bekleme süresi dolmadı, hafızadaki veriler sunuluyor
  4) Yeni (daha önce görülmemiş) gönderiler → sembol etiketleme ($BTC, #bitcoin, "Bitcoin", "NVDA" ...) → FinBERT
     (SentimentService.analyze_many) → SocialStore + SentimentFeed (sinyal motoru bu havuzu okur).
  5) Her turda terminale canlı günlük yazılır:  [SOCIAL SCRAPER] Reddit'ten 5 yeni canlı gönderi çekildi, FinBERT'e gönderiliyor...

Kullanım şartları: Reddit ve X/Nitter kullanım koşullarına, hız sınırlarına uy; varsayılan döngü 60 sn'dir. Bu kod yalnızca
herkese açık gönderileri okur, hesap/oturum açmaz, çerez kullanmaz.
"""
import datetime as dt
import email.utils
import hashlib
import html
import json
import logging
import re
import threading
import time
import urllib.parse
import xml.etree.ElementTree as ET
from collections import OrderedDict, deque
from typing import Callable, Deque, Dict, Iterable, List, Optional, Tuple

from services import market_providers as mp

log = logging.getLogger("coinfo.social")
TAG = "[SOCIAL SCRAPER]"
LABELS = {"reddit": "Reddit", "news": "Haber RSS", "twitter": "Twitter/X"}

CHROME_UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36"
BROWSER_HEADERS = {
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,application/json;q=0.8,*/*;q=0.7",
    "Accept-Language": "en-US,en;q=0.9",
    "Sec-Fetch-Mode": "navigate", "Sec-Fetch-Site": "none", "Sec-Fetch-Dest": "document", "Sec-Fetch-User": "?1",
    "Upgrade-Insecure-Requests": "1", "Cache-Control": "no-cache",
}

# Canlı haber RSS (Nitter çalışmasa da akışı besler): (görünen ad, url)
NEWS_FEEDS = [
    ("Google News · Kripto", "https://news.google.com/rss/search?q=bitcoin+crypto+when:1d&hl=en-US"),
    ("Google News · Altcoin", "https://news.google.com/rss/search?q=ethereum+OR+solana+OR+xrp+OR+dogecoin+when:1d&hl=en-US"),
    ("Google News · Hisse", "https://news.google.com/rss/search?q=nvidia+OR+tesla+OR+apple+stock+when:1d&hl=en-US"),
    ("CoinDesk", "https://www.coindesk.com/arc/outboundfeeds/rss/"),
    ("CoinTelegraph", "https://cointelegraph.com/rss"),
]

# Twitter/X alternatif aktarımlar (Nitter çökünce): hesap zaman tünelleri
TWITTER_HANDLES = ["Bitcoin", "Binance", "ethereum", "CryptoNews", "CoinDesk"]
SYNDICATION_URLS = [
    "https://syndication.twitter.com/srv/timeline-profile/screen-name/{h}",
    "https://cdn.syndication.twimg.com/timeline/profile?screen_name={h}",
]
NITTER_MIRRORS = ["https://nitter.privacydev.net", "https://nitter.poast.org", "https://nitter.lucabased.xyz", "https://nitter.spaceint.fr"]
NITTER_USER_RSS = "/{h}/rss"                        # hesap RSS'i; arama RSS'inden çok daha az engellenir
# Nitter/Syndication/RSSHub hepsi çökerse: Google News RSS'te X gönderilerini arayan yedek sorgular
X_NEWS_QUERIES = [
    ("Google News · X kripto", "https://news.google.com/rss/search?q=site:x.com+crypto+when:1d&hl=en-US"),
    ("Google News · X bitcoin", "https://news.google.com/rss/search?q=site:x.com+bitcoin+OR+ethereum+when:1d&hl=en-US"),
    ("Google News · Twitter", "https://news.google.com/rss/search?q=site:twitter.com+crypto+OR+bitcoin+when:1d&hl=en-US"),
]
RSSHUB_ROUTE = "/twitter/user/{h}"                  # RSSHub: çoğu örnek kendi X anahtarını ister; çalışmazsa sessizce atlanır
COOLDOWNS = {"reddit": 30.0, "news": 20.0, "twitter": 30.0}      # kaynak başına en az bekleme (sn)

# ---------------------------------------------------------------- sembol / hashtag etiketleme
# sym -> (tam isimler [küçük harf], düz metinde BÜYÜK HARFLİ ticker kabul edilsin mi)
SPEC: Dict[str, Tuple[List[str], bool]] = {
    "BTC": (["bitcoin"], True), "ETH": (["ethereum", "ether"], True), "SOL": (["solana"], True),
    "BNB": (["binance coin", "bnb chain"], True), "XRP": (["ripple"], True), "DOGE": (["dogecoin"], True),
    "LINK": (["chainlink"], False), "DOT": (["polkadot"], False), "AVAX": (["avalanche"], True),
    "NVDA": (["nvidia"], True), "TSLA": (["tesla"], True), "AAPL": (["apple inc"], True),
}
_ALIASES: Dict[str, str] = {}            # cashtag/hashtag küçük harf -> sembol
for _s, (_names, _) in SPEC.items():
    _ALIASES[_s.lower()] = _s
    for _n in _names:
        _ALIASES[_n.replace(" ", "")] = _s
_NAME_RE = {s: re.compile(r"\b(?:" + "|".join(re.escape(n) for n in names) + r")\b") for s, (names, _) in SPEC.items()}
_TICKER_RE = re.compile(r"\b(" + "|".join(s for s, (_, t) in SPEC.items() if t) + r")\b")
_CASH_RE = re.compile(r"\$([A-Za-z]{2,6})\b")
_HASH_RE = re.compile(r"#(\w{2,30})")
_URL_RE = re.compile(r"https?://\S+")


def tag_text(text: str) -> Tuple[List[str], List[str]]:
    """Metindeki varlık sembolleri ve hashtag'ler. ($BTC, #bitcoin, 'Bitcoin', büyük harfli 'ETH' ...)"""
    low = text.lower()
    syms = set()
    hashtags = _HASH_RE.findall(text)
    for tok in [c.lower() for c in _CASH_RE.findall(text)] + [h_.lower() for h_ in hashtags]:
        if tok in _ALIASES:
            syms.add(_ALIASES[tok])
    for s, rx in _NAME_RE.items():
        if rx.search(low):
            syms.add(s)
    syms.update(_TICKER_RE.findall(text))
    order = list(SPEC)
    return sorted(syms, key=order.index), [h_.lower() for h_ in dict.fromkeys(hashtags)][:8]


def clean(text: str) -> str:
    text = html.unescape(re.sub(r"<[^>]+>", " ", text or ""))
    return re.sub(r"\s+", " ", _URL_RE.sub("", text)).strip()


# ---------------------------------------------------------------- toplayıcılar (ağ: enjekte edilen fetch)
def parse_reddit(body: str) -> List[dict]:
    data = json.loads(body)
    out = []
    for ch in (data.get("data", {}) or {}).get("children", []):
        d = ch.get("data") or {}
        if not d.get("id") or d.get("stickied") or d.get("removed_by_category"):
            continue
        selftext = d.get("selftext") or ""
        if selftext.strip() in ("[removed]", "[deleted]"):
            selftext = ""
        text = clean((d.get("title") or "") + ". " + selftext[:500]) if selftext else clean(d.get("title") or "")
        if len(text) < 8:
            continue
        out.append({"id": "r_" + d["id"], "source": "reddit", "author": "r/" + str(d.get("subreddit", "?")),
                    "user": "u/" + str(d.get("author", "?")), "text": text[:600],
                    "url": "https://www.reddit.com" + str(d.get("permalink", "")),
                    "created_at": int(float(d.get("created_utc", time.time())) * 1000),
                    "meta": {"upvotes": d.get("score"), "comments": d.get("num_comments")}})
    return out


def parse_rss(body: str) -> List[dict]:
    root = ET.fromstring(body)
    out = []
    for it in root.iter("item"):
        title = clean(it.findtext("title") or "")
        link = it.findtext("link") or ""
        m = re.search(r"/status/(\d+)", link)
        if not m or len(title) < 8:
            continue
        who = (it.findtext("{http://purl.org/dc/elements/1.1/}creator") or it.findtext("author") or "").strip()
        if not who:
            um = re.search(r"(?:x|twitter)\.com/([A-Za-z0-9_]{1,15})/status/", link)
            who = "@" + um.group(1) if um else "@?"
        try:
            ts = int(email.utils.parsedate_to_datetime(it.findtext("pubDate") or "").timestamp() * 1000)
        except (TypeError, ValueError):
            ts = int(time.time() * 1000)
        out.append({"id": "t_" + m.group(1), "source": "twitter", "author": who, "user": who, "text": title[:600],
                    "url": "https://x.com/i/status/" + m.group(1), "created_at": ts, "meta": {}})
    return out


TWEET_TIME_FORMATS = ("%a %b %d %H:%M:%S %z %Y", "%Y-%m-%dT%H:%M:%S.%f%z", "%Y-%m-%dT%H:%M:%S%z")


def _tweet_ms(raw) -> int:
    for fmt in TWEET_TIME_FORMATS:
        try:
            return int(dt.datetime.strptime(str(raw), fmt).timestamp() * 1000)
        except (TypeError, ValueError):
            continue
    return int(time.time() * 1000)


def _walk_tweets(node, found: Dict[str, dict]) -> None:
    """__NEXT_DATA__ ağacında tweet nesnelerini (id_str + full_text/text) özyinelemeli bulur; biçim değişse de çalışsın."""
    if isinstance(node, dict):
        tid = node.get("id_str") or (str(node["id"]) if isinstance(node.get("id"), int) else None)
        txt = node.get("full_text") or node.get("text")
        if tid and isinstance(txt, str) and ("created_at" in node) and tid not in found:
            found[tid] = node
        for v in node.values():
            _walk_tweets(v, found)
    elif isinstance(node, list):
        for v in node:
            _walk_tweets(v, found)


def parse_syndication(body: str, handle: str) -> List[dict]:
    """syndication.twitter.com/srv/timeline-profile/screen-name/<hesap> → tweetler.
    Sayfa HTML'dir; <script id="__NEXT_DATA__"> içindeki JSON ayrıştırılır (JSON gövdesi de kabul edilir)."""
    m = re.search(r'<script[^>]*id="__NEXT_DATA__"[^>]*>(.*?)</script>', body or "", re.S)
    raw = m.group(1) if m else (body or "").strip()
    if not raw or raw[0] not in "{[":                                  # boş / HTML hata sayfası / "Rate limit exceeded" → JSONDecodeError yerine anlaşılır hata
        raise ValueError("Syndication yanıtı tweet verisi içermiyor (" + re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", raw))[:60].strip() + ")")
    try:
        data = json.loads(raw)
    except json.JSONDecodeError as exc:
        raise ValueError("Syndication JSON bozuk: " + str(exc)[:50]) from exc
    found: Dict[str, dict] = {}
    _walk_tweets(data, found)
    out = []
    for tid, t in found.items():
        raw = t.get("full_text") or t.get("text") or ""
        if t.get("retweeted_status"):                                   # RT: orijinal metni kullan
            rt = t["retweeted_status"]
            raw = rt.get("full_text") or rt.get("text") or raw
        text = clean(raw)
        user = (t.get("user") or {}).get("screen_name") or handle
        if len(text) < 8:
            continue
        out.append({"id": "t_" + tid, "source": "twitter", "author": "@" + user, "user": "@" + user, "text": text[:600],
                    "url": f"https://x.com/{user}/status/{tid}", "created_at": _tweet_ms(t.get("created_at")),
                    "meta": {"via": "syndication", "likes": t.get("favorite_count"), "retweets": t.get("retweet_count")}})
    return out


ATOM = "{http://www.w3.org/2005/Atom}"


def parse_reddit_atom(body: str) -> List[dict]:
    """Reddit .rss (Atom) → gönderiler. id 't3_abc' → 'r_abc' (JSON ile aynı kimlik: tekrar çekilmez)."""
    root = ET.fromstring(body)
    out = []
    for e in root.iter(ATOM + "entry"):
        raw_id = (e.findtext(ATOM + "id") or "").strip()
        title = clean(e.findtext(ATOM + "title") or "")
        if not raw_id or len(title) < 8:
            continue
        body_txt = clean(e.findtext(ATOM + "content") or "")
        body_txt = re.split(r"submitted by", body_txt, maxsplit=1, flags=re.I)[0].strip()
        text = (title + (". " + body_txt[:400] if len(body_txt) > 20 else ""))[:600]
        cat = e.find(ATOM + "category")
        sub_ = (cat.get("label") if cat is not None else "") or ("r/" + (cat.get("term", "?") if cat is not None else "?"))
        who = (e.findtext(f"{ATOM}author/{ATOM}name") or "u/?").strip()
        link = e.find(ATOM + "link")
        try:
            ts = int(dt.datetime.fromisoformat((e.findtext(ATOM + "updated") or "").replace("Z", "+00:00")).timestamp() * 1000)
        except ValueError:
            ts = int(time.time() * 1000)
        out.append({"id": "r_" + raw_id.split("_")[-1], "source": "reddit", "author": sub_, "user": who, "text": text,
                    "url": (link.get("href") if link is not None else "") or "", "created_at": ts, "meta": {"via": "rss"}})
    return out


def parse_news_rss(body: str, feed_name: str) -> List[dict]:
    """Haber RSS 2.0 (Google News / CoinDesk / CoinTelegraph) → gönderiler. Google News başlığı 'Başlık - Yayıncı' biçimindedir."""
    root = ET.fromstring(body)
    out = []
    for it in root.iter("item"):
        title = clean(it.findtext("title") or "")
        link = (it.findtext("link") or "").strip()
        if len(title) < 12 or not link:
            continue
        pub = (it.findtext("source") or "").strip()
        if feed_name.startswith("Google News") and " - " in title:
            title, tail = title.rsplit(" - ", 1)
            pub = pub or tail.strip()
        desc = clean(it.findtext("description") or "")
        if feed_name.startswith("Google News") or desc.lower().startswith(title.lower()[:30]):
            desc = ""                                  # Google News açıklaması başlığın tekrarı + bağlantılardır
        text = (title + (". " + desc[:300] if len(desc) > 20 else ""))[:600]
        try:
            ts = int(email.utils.parsedate_to_datetime(it.findtext("pubDate") or "").timestamp() * 1000)
        except (TypeError, ValueError):
            ts = int(time.time() * 1000)
        who = pub or feed_name
        out.append({"id": "n_" + hashlib.sha1((it.findtext("guid") or link).encode()).hexdigest()[:16], "source": "news", "author": who,
                    "user": feed_name, "text": text, "url": link, "created_at": ts, "meta": {}})
    return out


_ON_X = re.compile(r"^(?P<name>.{1,60}?)\s+on\s+(?:X|Twitter):\s*[\"“'‘]?(?P<txt>.+?)[\"”'’]?\s*(?:[-/|]\s*(?:X|Twitter))?$", re.S)


def parse_gnews_tweets(body: str, feed_name: str) -> List[dict]:
    """Google News RSS (site:x.com ...) → tweet benzeri gönderiler. Yalnızca X/Twitter gönderisine benzeyen öğeler alınır
    ('Ad on X: "metin"' başlığı, 'x.com'/'twitter.com' bağlantısı ya da yayıncı = X); sıradan haberler elenir."""
    root = ET.fromstring(body)
    out = []
    for it in root.iter("item"):
        title_raw = clean(it.findtext("title") or "")
        link = (it.findtext("link") or "").strip()
        pub = (it.findtext("source") or "").strip()
        src_url = (it.find("source").get("url") if it.find("source") is not None else "") or ""
        looks_x = bool(re.search(r"(?:^|\.)(?:x|twitter)\.com", src_url) or pub.lower() in ("x", "x (formerly twitter)", "twitter")
                       or re.search(r"\bon (?:X|Twitter):", title_raw))
        if not link or not looks_x:
            continue
        m = _ON_X.match(title_raw)
        name, text = (m.group("name").strip(), m.group("txt").strip()) if m else ("X", re.sub(r"\s*[-/|]\s*(?:X|Twitter)$", "", title_raw))
        text = clean(text)
        if len(text) < 12:
            continue
        try:
            ts = int(email.utils.parsedate_to_datetime(it.findtext("pubDate") or "").timestamp() * 1000)
        except (TypeError, ValueError):
            ts = int(time.time() * 1000)
        out.append({"id": "t_g" + hashlib.sha1((it.findtext("guid") or link).encode()).hexdigest()[:14], "source": "twitter", "author": name,
                    "user": name, "text": text[:600], "url": link, "created_at": ts, "meta": {"via": "google-news"}})
    return out


# Twitter arama sorguları: her turda sıradaki grup (Nitter'a nazik ol)
TWEET_QUERIES = [
    "bitcoin OR #bitcoin OR $BTC OR ethereum OR #ethereum OR $ETH",
    "solana OR $SOL OR $BNB OR $XRP OR dogecoin OR $DOGE",
    "crypto OR #crypto OR altcoin OR chainlink OR $LINK OR $AVAX",
    "$NVDA OR nvidia OR $TSLA OR tesla OR $AAPL OR stocks",
]


# ---------------------------------------------------------------- bellek içi depo
class SocialStore:
    """Kaynak başına ayrı halka tampon (reddit / twitter / news). Bir kaynak akışı doldursa bile diğerinin gönderileri
    eskimeden silinmez; hata (429, bağlantı) alan bir kaynağın eski gönderileri de ASLA silinmez. Toplam kapasite
    en az 200'dür (varsayılan: 3 × 300). Sorgu, tüm kaynakları created_at'e göre birleştirir."""
    MIN_TOTAL = 200

    def __init__(self, per_source: int = 300, max_seen: int = 8000, sources: Iterable[str] = ("reddit", "twitter", "news")):
        srcs = tuple(sources)
        per_source = max(int(per_source), -(-self.MIN_TOTAL // max(len(srcs), 1)))      # toplam ≥ 200 garantisi
        self.per_source = per_source
        self._items: Dict[str, Deque[dict]] = {s: deque(maxlen=per_source) for s in srcs}
        self._seen: "OrderedDict[str, None]" = OrderedDict()
        self._max_seen = max_seen
        self._lock = threading.Lock()

    @property
    def capacity(self) -> int:
        return self.per_source * len(self._items)

    def is_new(self, pid: str) -> bool:
        with self._lock:
            return pid not in self._seen

    def add(self, post: dict) -> None:
        with self._lock:
            self._seen[post["id"]] = None
            while len(self._seen) > self._max_seen:
                self._seen.popitem(last=False)
            self._items.setdefault(post["source"], deque(maxlen=self.per_source)).append(post)

    def mark_seen(self, pid: str) -> None:
        with self._lock:
            self._seen[pid] = None

    def _all(self) -> List[dict]:
        with self._lock:
            return [p for dq in self._items.values() for p in dq]

    def counts(self) -> Dict[str, int]:
        with self._lock:
            return {s: len(dq) for s, dq in self._items.items()}

    def query(self, symbol: Optional[str] = None, source: Optional[str] = None, limit: int = 50, since: int = 0) -> List[dict]:
        """Karışık (Reddit + Twitter + Haber) gönderiler, en yeni önce. source verilirse yalnızca o kaynak."""
        sym = symbol.upper() if symbol else None
        rows = [p for p in self._all() if (not sym or sym in p["symbols"]) and (not source or p["source"] == source) and p["created_at"] > since]
        rows.sort(key=lambda p: p["created_at"], reverse=True)
        return rows[:limit]

    def scores(self, window_s: float = 21600.0) -> dict:
        now = time.time() * 1000
        items = [p for p in self._all() if now - p["created_at"] <= window_s * 1000]
        by: Dict[str, List[dict]] = {}
        for p in items:
            for s in p["symbols"]:
                by.setdefault(s, []).append(p)
        def agg(rows):
            fb = sum(1 for r in rows if r["engine"] != "lexicon")
            return {"score": round(sum(r["score"] for r in rows) / len(rows), 1), "n": len(rows),
                    "pos": sum(1 for r in rows if r["label"] == "positive"), "neg": sum(1 for r in rows if r["label"] == "negative"),
                    "neu": sum(1 for r in rows if r["label"] == "neutral"),
                    "engine": "finbert" if fb == len(rows) else "lexicon" if fb == 0 else "mixed",
                    "latest_at": max(r["created_at"] for r in rows)}
        return {"symbols": {s: agg(r) for s, r in by.items()}, "market": agg(items) if items else None, "total": len(items)}

    def __len__(self) -> int:
        with self._lock:
            return sum(len(dq) for dq in self._items.values())


# ---------------------------------------------------------------- toplayıcı
class SocialCollector:
    def __init__(self, sentiment, feed, store: Optional[SocialStore] = None, fetch: Optional[Callable[..., str]] = None,
                 subreddits: Iterable[str] = ("CryptoCurrency", "Bitcoin", "wallstreetbets"), nitter: Iterable[str] = (), news: bool = True, news_feeds: Optional[List[Tuple[str, str]]] = None,
                 interval: float = 60.0, max_new: int = 40, reddit_ua: str = "", clock: Callable[[], float] = time.time,
                 twitter_handles: Iterable[str] = tuple(TWITTER_HANDLES), rsshub: Iterable[str] = ("https://rsshub.app",),
                 handles_per_cycle: int = 3, cooldowns: Optional[Dict[str, float]] = None, sleep: Callable[[float], None] = time.sleep):
        self.sentiment, self.feed = sentiment, feed
        self.store = store or SocialStore()
        self.handles = [h_.strip().lstrip("@") for h_ in twitter_handles if h_.strip()]
        self.rsshub = [r.strip().rstrip("/") for r in rsshub if r.strip()]
        self.handles_per_cycle = max(1, handles_per_cycle)
        self.cooldowns = {**COOLDOWNS, **(cooldowns or {})}
        self.sleep = sleep
        self._last_attempt: Dict[str, float] = {}
        self.served_from_memory = {"reddit": 0, "news": 0, "twitter": 0}
        self.skipped: List[str] = []
        self._hi = 0
        self._last_code = None
        self._tw_dead: Dict[str, float] = {}       # aktarım adı -> bu zamana kadar atla (art arda başarısız)
        self._tw_fail: Dict[str, int] = {}
        self._nitter_first = 0
        self.fetch = fetch or mp.http_get
        self.subs = [s.strip() for s in subreddits if s.strip()]
        self.nitter = [n.strip().rstrip("/") for n in nitter if n.strip()]
        self.interval, self.max_new, self.clock = interval, max_new, clock
        self.reddit_ua = reddit_ua or CHROME_UA
        self.news_feeds = list(news_feeds if news_feeds is not None else NEWS_FEEDS) if news else []
        self.transport = {"reddit": None, "twitter": None}
        self.logs: Deque[dict] = deque(maxlen=80)
        self.stats = {k: {"enabled": bool(v), "ok": None, "last_ok_at": None, "last_try_at": None, "last_error": None,
                          "last_count": 0, "total": 0, "history": deque([0] * 12, maxlen=24)}
                      for k, v in (("reddit", self.subs), ("news", self.news_feeds), ("twitter", self.handles or self.nitter))}
        self.cycles = 0
        self.started_at: Optional[float] = None
        self._tq = 0
        self._backoff: Dict[str, float] = {}
        self._run_lock = threading.Lock()
        self._stop = threading.Event()
        self._thread: Optional[threading.Thread] = None
        self.last_run_at = 0.0
        self.paused = False

    # ---- günlük
    def _log(self, level: int, msg: str) -> None:
        log.log(level, "%s %s", TAG, msg)
        self.logs.append({"ts": int(self.clock() * 1000), "level": logging.getLevelName(level), "msg": f"{TAG} {msg}"})

    # ---- kaynaklar
    def _get(self, url: str, accept: str) -> str:
        """Tarayıcı kimliğiyle GET (Chrome UA + Accept-Language + Sec-Fetch-*)."""
        return self.fetch(url, 8.0, self.reddit_ua, {**BROWSER_HEADERS, "Accept": accept})

    def _fetch_reddit(self) -> List[dict]:
        """Sıra: birleşik .json → birleşik .rss → alt-reddit'ler tek tek .rss. İlk çalışan aktarım kullanılır."""
        joined = "+".join(self.subs)
        errs: List[str] = []
        try:
            posts = parse_reddit(self._get(f"https://www.reddit.com/r/{joined}/new.json?limit=100&raw_json=1", "application/json,text/plain,*/*"))
            self._note_transport("json")
            return posts
        except Exception as exc:  # noqa: BLE001 — 403 / engel / HTML yanıt → RSS'e geç
            errs.append(f"json: {type(exc).__name__}: {exc}")
            if getattr(exc, "code", None) == 429:                # hız sınırı: RSS'e de yüklenme, havuzdaki veriyi koru, bekle
                self._log(logging.WARNING, "Reddit 429 (hız sınırı) — ek istek atılmıyor, hafızadaki gönderiler korunuyor")
                err429 = RuntimeError("Reddit 429 hız sınırı (" + errs[-1][:120] + ")")
                err429.code = 429  # type: ignore[attr-defined]
                raise err429
            self._log(logging.WARNING, f"Reddit .json başarısız ({errs[-1]}) → .rss beslemesine geçiliyor")
        try:
            posts = parse_reddit_atom(self._get(f"https://www.reddit.com/r/{joined}/new.rss?limit=100", "application/atom+xml,application/xml,text/xml,*/*"))
            if posts:
                self._note_transport("rss")
                return posts
            errs.append("rss: boş yanıt")
        except Exception as exc:  # noqa: BLE001
            errs.append(f"rss: {type(exc).__name__}: {exc}")
        posts, last = [], None
        for sname in self.subs:                                  # son çare: tek tek alt-reddit RSS
            try:
                posts += parse_reddit_atom(self._get(f"https://www.reddit.com/r/{sname}/new.rss?limit=50", "application/atom+xml,application/xml,text/xml,*/*"))
                self.sleep(1.0)
            except Exception as exc:  # noqa: BLE001
                last = exc
        if posts:
            self._note_transport("rss-tek-tek")
            return posts
        err = RuntimeError("Reddit .json ve .rss erişilemiyor (" + "; ".join(errs)[:200] + ")")
        err.code = getattr(last, "code", None)  # type: ignore[attr-defined]
        raise err

    def _note_transport(self, t: str) -> None:
        if self.transport["reddit"] != t:
            self._log(logging.INFO, f"Reddit aktarımı: {t.upper()}")
        self.transport["reddit"] = t

    def _fetch_news(self) -> List[dict]:
        posts, failed = [], []
        for name, url in self.news_feeds:
            try:
                got = parse_news_rss(self._get(url, "application/rss+xml,application/xml,text/xml,*/*"), name)
                posts += got
                if not got:
                    failed.append(f"{name}: boş")
            except Exception as exc:  # noqa: BLE001
                failed.append(f"{name}: {type(exc).__name__}")
        if not posts:
            raise RuntimeError("Haber RSS kaynaklarının hiçbiri yanıt vermiyor (" + "; ".join(failed)[:200] + ")")
        if failed:
            self._log(logging.WARNING, "Bazı haber kaynakları yanıt vermedi: " + "; ".join(failed)[:160])
        return posts

    def _note_tw(self, t: str) -> None:
        if self.transport["twitter"] != t:
            self._log(logging.INFO, f"Twitter/X aktarımı: {t.upper()}")
        self.transport["twitter"] = t

    def _tw_alive(self, kind: str) -> bool:
        return self._tw_dead.get(kind, 0) <= self.clock()

    def _tw_result(self, kind: str, ok: bool) -> None:
        """Bir aktarım art arda 3 kez çökerse 10 dk dinlendirilir (çöken servisi her turda dürtme)."""
        if ok:
            self._tw_fail[kind] = 0
            self._tw_dead.pop(kind, None)
            return
        self._tw_fail[kind] = self._tw_fail.get(kind, 0) + 1
        if self._tw_fail[kind] >= 3:
            self._tw_dead[kind] = self.clock() + 600
            self._tw_fail[kind] = 0
            self._log(logging.WARNING, f"Twitter/X aktarımı '{kind}' art arda başarısız → 10 dk dinlendiriliyor")

    def _nitter_user(self, handle: str, errs: List[str]) -> List[dict]:
        """Nitter aynalarında hesap RSS'i: /<hesap>/rss. Son çalışan ayna başa alınır."""
        n = len(self.nitter)
        for i in range(n):
            inst = self.nitter[(self._nitter_first + i) % n]
            try:
                posts = parse_rss(self._get(inst + NITTER_USER_RSS.format(h=urllib.parse.quote(handle)), "application/rss+xml,application/xml,text/xml,*/*"))
                if posts:
                    self._nitter_first = (self._nitter_first + i) % n
                    return posts
                errs.append(f"{inst.split('//')[-1]}: boş")
            except Exception as exc:  # noqa: BLE001
                errs.append(f"{inst.split('//')[-1]}: {type(exc).__name__}")
                self._last_code = getattr(exc, "code", self._last_code)
        return []

    def _twitter_profile(self, handle: str, errs: List[str]) -> List[dict]:
        """Bir hesabın son tweetleri. Sıra: Nitter hesap RSS → Syndication zaman tüneli → RSSHub. Çöken aktarım dinlendirilir."""
        if self.nitter and self._tw_alive("nitter"):
            posts = self._nitter_user(handle, errs)
            self._tw_result("nitter", bool(posts))
            if posts:
                self._note_tw("nitter-rss")
                return posts
        if self._tw_alive("syndication"):
            got: List[dict] = []
            for tpl in SYNDICATION_URLS:
                try:
                    got = parse_syndication(self._get(tpl.format(h=urllib.parse.quote(handle)), "text/html,application/json,*/*"), handle)
                    if got:
                        break
                    errs.append(f"@{handle} syndication: boş")
                except Exception as exc:  # noqa: BLE001
                    errs.append(f"@{handle} syndication: {type(exc).__name__}: {str(exc)[:50]}")
                    self._last_code = getattr(exc, "code", self._last_code)
            self._tw_result("syndication", bool(got))
            if got:
                self._note_tw("syndication")
                return got
        if self.rsshub and self._tw_alive("rsshub"):
            got = []
            for base in self.rsshub:
                try:
                    got = parse_rss(self._get(base + RSSHUB_ROUTE.format(h=urllib.parse.quote(handle)), "application/rss+xml,application/xml,text/xml,*/*"))
                    if got:
                        break
                    errs.append(f"@{handle} rsshub: boş")
                except Exception as exc:  # noqa: BLE001
                    errs.append(f"@{handle} rsshub: {type(exc).__name__}")
                    self._last_code = getattr(exc, "code", self._last_code)
            self._tw_result("rsshub", bool(got))
            if got:
                self._note_tw("rsshub")
                return got
        return []

    def _twitter_news_fallback(self, errs: List[str]) -> List[dict]:
        """Son çare: Google News RSS'te X gönderisi arayan sorgular (site:x.com crypto ...). Sonuç seyrek olabilir."""
        posts: List[dict] = []
        for name, url in X_NEWS_QUERIES:
            try:
                posts += parse_gnews_tweets(self._get(url, "application/rss+xml,application/xml,text/xml,*/*"), name)
            except Exception as exc:  # noqa: BLE001
                errs.append(f"{name}: {type(exc).__name__}")
        if posts:
            self._note_tw("gnews-x")
        else:
            errs.append("Google News X sorguları: eşleşen gönderi yok")
        return posts

    def _fetch_twitter(self) -> List[dict]:
        """Sıra: (1) hesap zaman tünelleri (Nitter RSS → Syndication → RSSHub), (2) Nitter arama RSS'i, (3) Google News 'site:x.com' yedeği.
        Her turda handles_per_cycle hesap dönüşümlü gezilir. Hiçbiri çalışmazsa hata yükseltilir (sahte tweet yok)."""
        posts: List[dict] = []
        errs: List[str] = []
        self._last_code = None
        if self.handles:
            n = min(self.handles_per_cycle, len(self.handles))
            picked = [self.handles[(self._hi + i) % len(self.handles)] for i in range(n)]
            self._hi = (self._hi + n) % len(self.handles)
            for i, hname in enumerate(picked):
                if i:
                    self.sleep(0.5)
                posts += self._twitter_profile(hname, errs)
        if not posts and self.nitter and self._tw_alive("nitter-search"):
            q = TWEET_QUERIES[self._tq % len(TWEET_QUERIES)]
            self._tq += 1
            path = "/search/rss?f=tweets&q=" + urllib.parse.quote_plus(q)
            for inst in self.nitter:
                try:
                    got = parse_rss(self._get(inst + path, "application/rss+xml,application/xml,text/xml,*/*"))
                    if got:
                        self._note_tw("nitter-search")
                        posts += got
                        break
                    errs.append(f"{inst.split('//')[-1]} arama: boş")
                except Exception as exc:  # noqa: BLE001
                    errs.append(f"{inst.split('//')[-1]} arama: {type(exc).__name__}")
            self._tw_result("nitter-search", bool(posts))
        if not posts:
            posts += self._twitter_news_fallback(errs)
        if not posts:
            err = RuntimeError("Twitter/X aktarımlarının hiçbiri çalışmıyor — Nitter/Syndication/RSSHub/Google News (" + "; ".join(errs)[:200] + ")")
            err.code = self._last_code  # type: ignore[attr-defined]
            raise err
        if errs:
            self._log(logging.WARNING, "Bazı Twitter/X uç noktaları yanıt vermedi: " + "; ".join(errs)[:160])
        return posts

    # ---- analiz
    def _analyze_and_store(self, source: str, posts: List[dict]) -> int:
        label = LABELS[source]
        uniq = {}
        for p in posts:                                  # aynı turda birden çok beslemede çıkan kopyaları (Google News sorguları örtüşür) tekle
            uniq.setdefault(p["id"], p)
        fresh = [p for p in uniq.values() if self.store.is_new(p["id"])]
        for p in fresh:                                  # aynı turda tekrar çekilmesin
            p["symbols"], p["tags"] = tag_text(p["text"])
        fresh.sort(key=lambda p: (not p["symbols"], -p["created_at"]))     # sembollü gönderiler önce
        take, rest = fresh[: self.max_new], fresh[self.max_new:]
        for p in rest:
            self.store.mark_seen(p["id"])                # kuyruk taşması: analiz edilmeden "görüldü" say
        if not take:
            self._log(logging.INFO, f"{label}'ten yeni gönderi yok")
            return 0
        self._log(logging.INFO, f"{label}'ten {len(take)} yeni canlı gönderi çekildi, FinBERT'e gönderiliyor...")
        try:
            res = self.sentiment.analyze_many([(p["text"], p["symbols"][0] if p["symbols"] else None, "auto") for p in take])
        except Exception as exc:  # noqa: BLE001
            self._log(logging.ERROR, f"FinBERT analizi başarısız: {type(exc).__name__}: {exc}")
            return 0
        now_ms = int(self.clock() * 1000)
        for p, r in zip(take, res):
            p.update({"label": r["label"], "label_tr": r["label_tr"], "score": r["score"], "confidence": r["confidence"],
                      "engine": r["engine"], "language": r.get("language"), "latency_ms": r.get("latency_ms"), "fetched_at": now_ms})
            self.store.add(p)
            for s in p["symbols"] + ["MARKET"]:
                self.feed.record(s, r["score"], r["engine"])
        fb = sum(1 for r in res if r["engine"] != "lexicon")
        avg = sum(r["score"] for r in res) / len(res)
        self._log(logging.INFO, f"{len(res)} {label} gönderisi analiz edildi · ort. skor {avg:.0f} · FinBERT {fb} / yedek {len(res) - fb}")
        return len(take)

    # ---- bir tur
    def run_once(self, force: bool = False) -> dict:
        """Bir toplama turu. Her kaynak kendi bekleme süresine (Reddit: 30 sn) uyar: süre dolmadıysa ağa GİDİLMEZ,
        hafızadaki gönderiler olduğu gibi sunulur. `force` yalnızca duraklatmayı/kilidi etkilemez, bekleme süresini ASLA aşmaz."""
        if self.paused or not self._run_lock.acquire(blocking=False):
            return self.status()
        try:
            self.cycles += 1
            self.skipped = []
            now0 = self.clock()
            ran = False
            for src, fn in (("reddit", self._fetch_reddit), ("news", self._fetch_news), ("twitter", self._fetch_twitter)):
                st = self.stats[src]
                if not st["enabled"]:
                    continue
                name = LABELS[src]
                left = self.cooldowns.get(src, 0) - (self.clock() - self._last_attempt.get(src, -1e12))
                if left > 0:
                    self.skipped.append(src)
                    self.served_from_memory[src] += 1
                    self._log(logging.INFO, f"{name} için bekleme süresi dolmadı, hafızadaki veriler sunuluyor")
                    continue
                if self._backoff.get(src, 0) > self.clock():
                    self.skipped.append(src)
                    self.served_from_memory[src] += 1
                    self._log(logging.INFO, f"{name} hız sınırı beklemesinde ({self._backoff[src] - self.clock():.0f} sn kaldı), hafızadaki veriler sunuluyor")
                    continue
                ran = True
                self._last_attempt[src] = self.clock()
                st["last_try_at"] = int(self.clock() * 1000)
                try:
                    posts = fn()
                    n = self._analyze_and_store(src, posts)
                    st.update(ok=True, last_ok_at=int(self.clock() * 1000), last_error=None, last_count=n)
                    st["total"] += n
                    st["history"].append(n)
                    self._backoff.pop(src, None)
                except Exception as exc:  # noqa: BLE001
                    msg = f"{type(exc).__name__}: {exc}"[:220]
                    st.update(ok=False, last_error=msg, last_count=0)
                    st["history"].append(0)
                    code = getattr(exc, "code", None)
                    wait = 120 if code in (403, 429) or src == "twitter" else 60 if src in ("reddit", "news") else 0
                    if wait:
                        self._backoff[src] = self.clock() + wait
                    kept = self.store.counts().get(src, 0)
                    self._log(logging.WARNING, f"{name} çekilemedi: {msg}" + (f" → {wait} sn bekleniyor" if wait else "")
                              + f" · hafızadaki {kept} {name} gönderisi korunuyor")
            if ran:
                self.last_run_at = now0
            return self.status()
        finally:
            self._run_lock.release()

    # ---- arka plan döngüsü
    def start(self) -> None:
        if self._thread and self._thread.is_alive():
            return
        self.started_at = self.clock()
        self._stop.clear()
        self._thread = threading.Thread(target=self._loop, name="social-scraper", daemon=True)
        self._thread.start()
        self._log(logging.INFO, f"Canlı toplama başladı · her {self.interval:.0f} sn · Reddit: {', '.join('r/' + s for s in self.subs) or '—'} · "
                                f"Haber RSS: {len(self.news_feeds)} kaynak · Twitter/X: {len(self.handles)} hesap (Nitter RSS → Syndication → RSSHub → Google News) · {len(self.nitter)} Nitter aynası · hafıza: {self.store.capacity} gönderi")

    def _loop(self) -> None:
        while not self._stop.is_set():
            try:
                self.run_once()
            except Exception as exc:  # noqa: BLE001 — döngü asla ölmesin
                self._log(logging.ERROR, f"Beklenmeyen hata: {type(exc).__name__}: {exc}")
            self._stop.wait(self.interval)

    def stop(self) -> None:
        self._stop.set()

    def pause(self) -> None:
        self.paused = True
        self._log(logging.WARNING, "Toplama DURDURULDU (acil durdurma) — yeni gönderi çekilmeyecek")

    def resume(self) -> None:
        self.paused = False
        self._log(logging.INFO, "Toplama yeniden başlatıldı")

    def status(self) -> dict:
        srcs = {}
        for k, st in self.stats.items():
            h_ = list(st["history"])
            srcs[k] = {**{x: st[x] for x in ("enabled", "ok", "last_ok_at", "last_try_at", "last_error", "last_count", "total")},
                       "history": h_, "rate_per_min": round(sum(h_[-3:]) / 3 * 60 / max(self.interval, 1), 1)}
        srcs["reddit"]["subreddits"] = self.subs
        srcs["twitter"]["instances"] = self.nitter
        srcs["twitter"]["handles"] = ["@" + h_ for h_ in self.handles]
        srcs["twitter"]["rsshub"] = self.rsshub
        srcs["twitter"]["transport"] = self.transport["twitter"]
        cnt = self.store.counts()
        for k in srcs:
            cd = self.cooldowns.get(k, 0)
            srcs[k]["cooldown_s"] = cd
            srcs[k]["cooldown_left_s"] = max(0, round(cd - (self.clock() - self._last_attempt.get(k, -1e12)), 1)) if k in self._last_attempt else 0
            srcs[k]["served_from_memory"] = self.served_from_memory[k]
            srcs[k]["in_memory"] = cnt.get(k, 0)
        srcs["reddit"]["transport"] = self.transport["reddit"]
        srcs["news"]["feeds"] = [n for n, _ in self.news_feeds]
        return {"running": bool(self._thread and self._thread.is_alive() and not self._stop.is_set()) and not self.paused, "paused": self.paused, "interval_s": self.interval,
                "cycles": self.cycles, "stored": len(self.store), "buffer": {"capacity": self.store.capacity, "per_source": self.store.per_source, "counts": self.store.counts()},
                "skipped": list(self.skipped), "last_run_at": int(self.last_run_at * 1000), "sources": srcs,
                "logs": list(self.logs)[-40:]}
