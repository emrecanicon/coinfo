  /* ===== includes/api.php — FastAPI istemcisi (fetch) + akıllı hata toleransı + canlı duygu skoru deposu =====
     Backend adresi COINFO_CONFIG.baseUrl'den gelir (includes/config.php). Sunucu kapalıysa uygulama ÇÖKMEZ:
     konsola bir kez uyarı yazılır, arayüz sahte (mock) veriyle çalışmaya devam eder, sunucu açılınca otomatik canlıya döner. */

  /* ================= API istemcisi ================= */
  const Api = (function () {
    const cfg = COINFO_CONFIG;
    const listeners = new Set();
    // mode: 'checking' (ilk kontrol) | 'live' (FinBERT yüklü) | 'fallback' (sunucu açık, model yok → yedek analizör) | 'mock' (sunucu kapalı)
    let st = { online: null, mode: 'checking', models: [], error: null, checkedAt: 0 };
    let timer = null, started = false;
    const warned = {};   // HTTP hatası uyarısı yol başına bir kez (konsol spam'ini önler)

    const emit = () => listeners.forEach((fn) => { try { fn(st); } catch (e) { /* dinleyici hatası uygulamayı durdurmasın */ } });

    function markOffline(err) {
      if (st.online !== false) {
        console.warn('[COINFO] FastAPI sunucusuna ulaşılamıyor (' + cfg.baseUrl + ') → MOCK veri moduna geçildi. '
          + 'Sunucu başlatılınca otomatik olarak canlı moda dönülecek.', err && err.message ? '(' + err.message + ')' : '');
      }
      st = { ...st, online: false, mode: 'mock', error: (err && err.message) || 'bağlantı hatası', checkedAt: Date.now() };
      emit();
    }

    function markOnline(health) {
      if (st.online !== true) console.info('[COINFO] FastAPI sunucusuna bağlanıldı (' + cfg.baseUrl + ') → canlı veri modu.');
      const models = health && health.models ? health.models : st.models;
      const degraded = health ? health.status !== 'ok' : st.mode === 'fallback';
      st = { online: true, mode: degraded ? 'fallback' : 'live', models, error: null, checkedAt: Date.now() };
      emit();
    }

    async function request(path, { method = 'GET', body, timeout } = {}) {
      const ctl = new AbortController();
      const tm = setTimeout(() => ctl.abort(), timeout || cfg.analyzeTimeout);
      try {
        const res = await fetch(cfg.baseUrl + path, {
          method, mode: 'cors', signal: ctl.signal,
          headers: body ? { 'Content-Type': 'application/json' } : undefined,
          body: body ? JSON.stringify(body) : undefined
        });
        if (!res.ok) { const e = new Error('HTTP ' + res.status); e.status = res.status; throw e; }
        return await res.json();
      } finally { clearTimeout(tm); }
    }

    // Sunucu kapalıyken (devre kesici) istek atılmaz → null döner; yeniden deneme sağlık kontrolü ile yapılır.
    async function call(path, opts) {
      if (st.online === false) return null;
      try {
        const data = await request(path, opts);
        if (st.online !== true) markOnline();
        delete warned[path];
        return data;
      } catch (e) {
        if (e.status) {
          if (!warned[path]) { warned[path] = 1; console.warn('[COINFO] API yanıtı başarısız: ' + path + ' → ' + e.message + ' (mock veriye düşülür; düzelince otomatik canlıya dönülür)'); }
          return null;
        }   // sunucu açık ama hata verdi
        markOffline(e);                                                                                         // ağ hatası / zaman aşımı
        return null;
      }
    }

    async function ping() {
      try { markOnline(await request('/health', { timeout: cfg.healthTimeout })); } catch (e) { markOffline(e); }
      schedule();
    }

    function schedule() {
      clearTimeout(timer);
      if (started) timer = setTimeout(ping, st.online === false ? cfg.offlineInterval : cfg.healthInterval);
    }

    return {
      get: () => st,
      subscribe(fn) { listeners.add(fn); fn(st); return () => listeners.delete(fn); },
      start() { if (started) return; started = true; ping(); },
      stop() { started = false; clearTimeout(timer); },
      /** Devre kesiciyi sıfırla ve sunucuyu HEMEN yokla (Yenile butonları için). */
      async recheck() { clearTimeout(timer); await ping(); },
      /** Genel POST (devre kesicili) → JSON veya null. */
      postJson(path, body, timeout) { return call(path, { method: 'POST', body: body || {}, timeout: timeout || cfg.batchTimeout }); },
      /** Genel GET (devre kesicili) → JSON veya null. */
      getJson(path, timeout) { return call(path, { timeout: timeout || cfg.analyzeTimeout }); },
      /** Tek metin → API sonucu (label, label_tr, score, confidence, engine, latency_ms ...) veya null (mock'a düş). */
      analyze(text, symbol, language) {
        return call('/sentiment/analyze', { method: 'POST', body: { text, symbol: symbol || null, language: language || 'auto' }, timeout: cfg.analyzeTimeout });
      },
      /** Çoklu metin → sonuç dizisi (items: [{ id, text, symbol, language }]) veya null. Parçalara bölünür. */
      async batch(items) {
        const out = [];
        for (let i = 0; i < items.length; i += cfg.batchChunk) {
          const r = await call('/sentiment/batch', { method: 'POST', body: { items: items.slice(i, i + cfg.batchChunk) }, timeout: cfg.batchTimeout });
          if (!r) return null;
          out.push(...r.results);
        }
        return out;
      }
    };
  })();

  function useApiStatus() {
    const [s, setS] = useState(Api.get());
    useEffect(() => Api.subscribe(setS), []);
    return s;
  }

  /* ================= Canlı duygu skoru deposu ================= */
  /* Skorlar artık GERÇEK gönderilerden gelir: backend Reddit/X gönderilerini toplar, FinBERT ile analiz eder ve
     GET /api/social/scores ile varlık başına ortalamayı verir. Hiç gerçek gönderi yoksa (toplayıcı yeni açıldı, kaynaklar
     engelli vb.) source='mock' (waiting=true) olur ve varlıklar yedek mock skorlarını korur. */
  const LiveScores = (function () {
    const cfg = COINFO_CONFIG;
    const listeners = new Set();
    const EMPTY = { source: 'mock', engine: null, scores: {}, avg: null, n: 0, updatedAt: 0, waiting: false };
    let snap = EMPTY, timer = null, started = false, busy = false, unsub = null, unsoc = null;

    const emit = () => listeners.forEach((fn) => { try { fn(snap); } catch (e) { /* yoksay */ } });
    const toMock = (waiting) => { if (snap.source !== 'mock' || snap.waiting !== !!waiting) { snap = { ...EMPTY, waiting: !!waiting, updatedAt: Date.now() }; emit(); } };

    async function refresh() {
      if (busy || Api.get().online === false) return;
      busy = true;
      try {
        const r = await Api.getJson('/social/scores');
        if (!r || !r.symbols) { toMock(false); return; }
        const scores = {};
        let wSum = 0, wTot = 0, all = 0, fb = 0;
        Object.keys(r.symbols).forEach((sym) => {
          const x = r.symbols[sym];
          if (!ASSETS.some((a) => a.sym === sym) || !(x.n > 0)) return;
          scores[sym] = { score: Math.round(x.score), n: x.n, pos: x.pos, neg: x.neg, neu: x.neu, engine: x.engine };
          wSum += x.score * x.n; wTot += x.n; all += x.n; if (x.engine !== 'lexicon') fb += x.n;
        });
        if (!all) { toMock(true); return; }
        const mk = r.market && r.market.n ? Math.round(r.market.score) : Math.round(wSum / wTot);
        snap = { source: 'api', waiting: false, scores, avg: mk, n: all, updatedAt: Date.now(), engine: fb === all ? 'finbert' : fb === 0 ? 'lexicon' : 'mixed' };
        emit();
      } catch (e) { /* biçim hatası → mevcut durum */ } finally { busy = false; }
    }

    return {
      get: () => snap,
      refresh,
      subscribe(fn) { listeners.add(fn); fn(snap); return () => listeners.delete(fn); },
      start() {
        if (started) return;
        started = true;
        unsub = Api.subscribe((s) => { if (!started) return; if (s.online) refresh(); else toMock(false); });
        unsoc = LiveSocial.subscribe((sc) => { if (started && sc.source === 'api' && sc.fresh) refresh(); });   // yeni gönderi geldikçe skoru tazele
        timer = setInterval(refresh, cfg.refreshInterval);
      },
      stop() { started = false; clearInterval(timer); if (unsub) unsub(); if (unsoc) unsoc(); unsub = unsoc = null; }
    };
  })();

  function useLiveScores() {
    const [s, setS] = useState(LiveScores.get());
    useEffect(() => LiveScores.subscribe(setS), []);
    return s;
  }

  /* Varlığın gösterilecek skoru: canlı (API) varsa o, yoksa mock */
  const scoreOf = (live, a) => (live && live.scores && live.scores[a.sym] ? live.scores[a.sym].score : a.score);

  /* Veri kaynağı rozeti için ortak metinler */
  function sourceInfo(live, api) {
    if (live && live.source === 'api') {
      return live.engine === 'lexicon'
        ? { text: 'Yedek analizör · canlı sosyal veri', tone: 'text-hold', live: true }
        : { text: 'FinBERT · canlı sosyal veri', tone: 'text-buy-neon', live: true };
    }
    if (live && live.waiting) return { text: 'Canlı gönderi bekleniyor · mock skor', tone: 'text-hold', live: false };
    return { text: api && api.mode === 'checking' ? 'API kontrol ediliyor…' : 'Mock veri · API kapalı', tone: 'text-muted', live: false };
  }

  /* ================= Canlı piyasa fiyatı deposu (/market/ticker + /market/prices) ================= */
  /* source: 'api' (canlı) | 'mock'. Fiyat servisi (internet/Binance/Yahoo) yanıt vermezse son canlı veri `staleAfter` süresince
     korunur, sonra yumuşak biçimde mock'a dönülür; arayüz hiçbir durumda hata vermez. */
  const LiveMarket = (function () {
    const cfg = COINFO_CONFIG;
    const listeners = new Set();
    const EMPTY = { source: 'mock', prices: {}, ticker: [], count: 0, updatedAt: 0, lastOk: 0, delayedCount: 0, failed: [] };
    let snap = EMPTY, timer = null, started = false, busy = false, unsub = null;
    const emit = () => listeners.forEach((fn) => { try { fn(snap); } catch (e) { /* yoksay */ } });
    const toMock = () => { if (snap.source !== 'mock') { snap = { ...EMPTY, updatedAt: Date.now() }; emit(); } };

    async function refresh() {
      if (busy || Api.get().online === false) return;
      busy = true;
      try {
        const [pr, tk] = await Promise.all([Api.getJson('/market/prices'), Api.getJson('/market/ticker')]);
        const okItems = pr && Array.isArray(pr.items) ? pr.items.filter((x) => x && x.price > 0 && Number.isFinite(x.change_pct)) : [];
        if (!okItems.length) {
          if (snap.source === 'api' && Date.now() - snap.lastOk > cfg.staleAfter) toMock();   // eski canlı veri korunur, çok eskiyse mock
          return;
        }
        const prices = {};
        okItems.forEach((x) => { prices[x.symbol] = { price: x.price, chg: x.change_pct, vol: x.volume_usd, src: x.source, stale: !!x.stale, delayed: !!x.delayed }; });
        const ticker = tk && Array.isArray(tk.items) && tk.items.length
          ? tk.items.filter((x) => x && x.price > 0).map((x) => ({ sym: x.symbol, price: x.price, chg: x.change_pct, stale: !!x.stale }))
          : okItems.map((x) => ({ sym: x.symbol, price: x.price, chg: x.change_pct, stale: !!x.stale }));
        snap = { source: 'api', prices, ticker, count: okItems.length, updatedAt: Date.now(), lastOk: Date.now(),
          delayedCount: okItems.filter((x) => x.delayed).length, failed: pr.providers_failed || [] };
        emit();
      } catch (e) { /* beklenmeyen biçim → mevcut durumu koru */ } finally { busy = false; }
    }

    return {
      get: () => snap,
      refresh,
      subscribe(fn) { listeners.add(fn); fn(snap); return () => listeners.delete(fn); },
      start() {
        if (started) return;
        started = true;
        unsub = Api.subscribe((s) => { if (!started) return; if (s.online) refresh(); else toMock(); });
        timer = setInterval(refresh, cfg.marketInterval);
      },
      stop() { started = false; clearInterval(timer); if (unsub) unsub(); unsub = null; }
    };
  })();

  function useLiveMarket() {
    const [s, setS] = useState(LiveMarket.get());
    useEffect(() => LiveMarket.subscribe(setS), []);
    return s;
  }

  /* ================= Algoritmik sinyal deposu (/signals/latest) ================= */
  /* Backend sinyali: FinBERT duygu skoru + canlı fiyat/24s değişim. Duygu skorları yenilendiğinde sinyaller de hemen yenilenir. */
  const LiveSignals = (function () {
    const cfg = COINFO_CONFIG;
    const listeners = new Set();
    const EMPTY = { source: 'mock', items: [], by: {}, updatedAt: 0, lastOk: 0, sentimentSymbols: 0 };
    let snap = EMPTY, timer = null, started = false, busy = false, unA = null, unS = null, lastScoreTs = 0;
    const emit = () => listeners.forEach((fn) => { try { fn(snap); } catch (e) { /* yoksay */ } });
    const toMock = () => { if (snap.source !== 'mock') { snap = { ...EMPTY, updatedAt: Date.now() }; emit(); } };

    async function refresh() {
      if (busy || Api.get().online === false) return;
      busy = true;
      try {
        const r = await Api.getJson('/signals/latest');
        const items = r && Array.isArray(r.signals) ? r.signals.filter((x) => x && x.symbol && x.signal && x.price > 0) : [];
        if (!items.length) { if (snap.source === 'api' && Date.now() - snap.lastOk > cfg.staleAfter) toMock(); return; }
        const by = {};
        items.forEach((x) => { by[x.symbol] = x; });
        snap = { source: 'api', items, by, updatedAt: Date.now(), lastOk: Date.now(), sentimentSymbols: r.sentiment_symbols || 0 };
        emit();
      } catch (e) { /* mevcut durumu koru */ } finally { busy = false; }
    }

    return {
      get: () => snap,
      refresh,
      subscribe(fn) { listeners.add(fn); fn(snap); return () => listeners.delete(fn); },
      start() {
        if (started) return;
        started = true;
        unA = Api.subscribe((s) => { if (!started) return; if (s.online) refresh(); else toMock(); });
        unS = LiveScores.subscribe((sc) => { if (started && sc.source === 'api' && sc.updatedAt !== lastScoreTs) { lastScoreTs = sc.updatedAt; refresh(); } });
        timer = setInterval(refresh, cfg.signalInterval);
      },
      stop() { started = false; clearInterval(timer); if (unA) unA(); if (unS) unS(); unA = unS = null; }
    };
  })();

  function useLiveSignals() {
    const [s, setS] = useState(LiveSignals.get());
    useEffect(() => LiveSignals.subscribe(setS), []);
    return s;
  }

  /* Backend sinyal adı → SIGNAL tablosu anahtarı / kısa ad */
  const SIG_KEY = { 'GÜÇLÜ AL': 'Güçlü AL', 'AL': 'AL', 'NÖTR': 'NÖTR', 'SAT': 'SAT', 'GÜÇLÜ SAT': 'Güçlü SAT' };
  const sigKeyOf = (s) => SIG_KEY[s] || 'NÖTR';

  /* Fiyat kaynağı rozeti: canlı / gecikmeli hisse / mock */
  function priceSourceInfo(lm) {
    if (lm && lm.source === 'api') {
      const srcs = Array.from(new Set(Object.keys(lm.prices).map((k) => lm.prices[k].src)));
      return { text: 'Canlı fiyat · ' + srcs.join(' + '), tone: 'text-buy-neon', live: true };
    }
    return { text: 'Mock fiyat · canlı servis yok', tone: 'text-muted', live: false };
  }


  /* ================= Canlı sosyal akış deposu (/social/feed + /social/status) ================= */
  /* source: 'api' (toplayıcı açık; items boş olabilir) | 'mock' (backend kapalı / toplayıcı devre dışı). Sahte gönderi ÜRETİLMEZ. */
  const LiveSocial = (function () {
    const cfg = COINFO_CONFIG;
    const listeners = new Set();
    const EMPTY = { source: 'mock', items: [], status: null, updatedAt: 0, fresh: false, newest: 0 };
    let snap = EMPTY, timer = null, started = false, busy = false, unsub = null;
    const emit = () => Array.from(listeners).forEach((fn) => { try { fn(snap); } catch (e) { /* bir dinleyici çökse de diğerleri çalışsın */ } });
    const arr = (x) => (Array.isArray(x) ? x : []);
    // Backend'den gelen gönderiyi güvenli biçime getir: eksik alan JS'i asla çökertmesin.
    const norm = (p) => (p && typeof p === 'object' && p.id != null && typeof p.text === 'string') ? {
      ...p, symbols: arr(p.symbols), tags: arr(p.tags), label_tr: p.label_tr || 'NÖTR', confidence: Number.isFinite(p.confidence) ? p.confidence : 0,
      created_at: Number.isFinite(p.created_at) ? p.created_at : Date.now(), source: p.source || 'reddit', author: p.author || '', user: p.user || ''
    } : null;
    // Geçici hata (429, bağlantı kopması, sunucu kapalı): ekrandaki gerçek gönderileri SİLME, yalnızca "eski" işaretle.
    const toMock = () => {
      if (arr(snap.items).length) { if (!snap.stale) { snap = { ...snap, stale: true, fresh: false }; emit(); } return; }
      if (snap.source !== 'mock') { snap = { ...EMPTY, updatedAt: Date.now() }; emit(); }
    };

    async function refresh(force) {
      try {
        if (busy || Api.get().online === false) return;
        busy = true;
        if (force) { try { await Api.postJson('/social/refresh', {}, cfg.batchTimeout); } catch (e) { /* tarama başarısız olsa da havuz okunur */ } }
        let feed = null, status = null;
        try { [feed, status] = await Promise.all([Api.getJson('/social/feed?limit=120'), Api.getJson('/social/status')]); } catch (e) { feed = null; }
        if (!feed || !Array.isArray(feed.items)) { toMock(); return; }          // geçici hata: eski gönderiler ekranda kalır
        const fresh = feed.items.map(norm).filter(Boolean);
        const prev = arr(snap.items);
        const items = fresh.length ? fresh : prev;                               // boş yanıt eldeki gönderileri silmez
        const newest = items.length ? items[0].created_at : 0;
        const changed = items.length !== prev.length || !!(items[0] && prev[0] && items[0].id !== prev[0].id) || !!(status && snap.status && status.cycles !== snap.status.cycles);
        snap = { source: 'api', items, status: (status && typeof status === 'object') ? status : snap.status, updatedAt: Date.now(), fresh: changed, newest, stale: false };
        emit();
      } catch (e) { /* biçim hatası → mevcut durum korunur */ } finally { busy = false; }
    }

    return {
      get: () => snap,
      refresh,
      subscribe(fn) { listeners.add(fn); fn(snap); return () => listeners.delete(fn); },
      start() {
        if (started) return;
        started = true;
        unsub = Api.subscribe((s) => { try { if (!started) return; if (s && s.online) refresh(false); else toMock(); } catch (e) { /* yoksay */ } });
        timer = setInterval(() => { try { refresh(false); } catch (e) { /* yoksay */ } }, cfg.socialInterval);
      },
      stop() { started = false; clearInterval(timer); if (unsub) unsub(); unsub = null; }
    };
  })();

  function useLiveSocial() {
    const [s, setS] = useState(LiveSocial.get());
    useEffect(() => LiveSocial.subscribe(setS), []);
    return (s && Array.isArray(s.items)) ? s : { source: 'mock', items: [], status: null, updatedAt: 0, fresh: false, newest: 0 };
  }

  /* Tüm "Yenile" butonları bunu çağırır: sunucuyu yeniden yokla → fiyat, sinyal, sosyal akış ve skorları API'den tekrar çek.
     Sunucu kapalıysa hiçbir şey çökmez; mock veri sürer. */
  async function refreshAll(opts) {
    const o = opts || {};
    if (Api.get().online !== true) await Api.recheck();
    if (Api.get().online !== true) return false;
    await Promise.all([
      o.market === false ? null : LiveMarket.refresh(),
      o.social === false ? null : LiveSocial.refresh(!!o.force),
      o.signals === false ? null : LiveSignals.refresh()
    ]);
    await LiveScores.refresh();
    if (o.signals !== false) await LiveSignals.refresh();       // yeni skorlarla sinyalleri tazele
    return true;
  }
