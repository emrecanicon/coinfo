  /* ===== pages/dashboard.php — Ana Dashboard: fiyat & duygu grafiği, sinyal kartı, Korku/Açgözlülük göstergesi (Gauge), sosyal akış ===== */

  /* ================= Varlık sekmeleri ================= */
function AssetBar({ market, watch, sym, onSelect, onEdit }) {
    return h('div', { className: 'border-b border-ink-line' },
      h('div', { className: 'page-w flex items-center justify-between gap-4 py-3' },
        h('div', { role: 'tablist', 'aria-label': 'Varlıklar', className: 'no-scrollbar flex min-w-0 gap-1.5 overflow-x-auto' },
          tabAssets(watch, sym).map((a) => {
            const m = market.find((x) => x.sym === a.sym), up = m.chg >= 0, act = a.sym === sym;
            return h('button', { key: a.sym, role: 'tab', type: 'button', 'aria-selected': act, onClick: () => onSelect(a.sym), title: a.name,
              className: 'flex h-10 shrink-0 items-center gap-2 rounded-lg border px-3.5 font-mono text-[12px] font-medium transition-colors ' + (act ? 'border-buy/40 bg-buy/10 text-buy-neon' : 'border-transparent text-soft hover:bg-white/[0.04] hover:text-white') },
              a.sym, h('span', { className: 'text-[10px] tabular-nums ' + (up ? 'text-buy-neon' : 'text-sell') }, pct(m.chg)));
          })),
        h('div', { className: 'flex shrink-0 items-center gap-3' },
          h(RefreshButton, { onClick: () => refreshAll({ force: true }), label: 'Yenile', title: 'Fiyat, sinyal, skor ve sosyal akışı API\'den yeniden çek' }),
          h('button', { type: 'button', onClick: onEdit, className: 'hidden shrink-0 items-center gap-1.5 font-mono text-[11px] text-muted transition-colors hover:text-link md:flex' }, h(IStar, { className: 'h-3.5 w-3.5' }), 'Takip listesi · ' + watch.length + ' varlık'))));
  }

  /* ================= Fiyat + Duygu grafiği ================= */
function PriceSentimentChart({ asset, live }) {
    const [range, setRange] = useState('1G');
    const [hover, setHover] = useState(null);
    const [wrapRef, w] = useWidth();
    const t0 = useRef(Date.now()).current;
    const pts = useMemo(() => genSeries(asset, range), [asset.sym, asset.score, range, Math.round(Math.log(asset.price) * 100)]);   // fiyat %1'den fazla oynarsa seri yeniden üretilir
    const R = RANGES[range], N = R.N;
    const H = w >= 820 ? 340 : 250, pad = { l: 52, r: 34, t: 12, b: 26 };
    const iw = Math.max(120, w - pad.l - pad.r), ih = H - pad.t - pad.b;
    const prices = pts.map((p) => p.price);
    let pmin = Math.min.apply(null, prices), pmax = Math.max.apply(null, prices);
    const span = (pmax - pmin) || pmax * 0.01;
    pmin -= span * 0.12; pmax += span * 0.12;
    const X = (i) => pad.l + (i * iw) / (N - 1);
    const YP = (v) => pad.t + (1 - (v - pmin) / (pmax - pmin)) * ih;
    const YS = (v) => pad.t + (1 - v / 100) * ih;
    const line = (fy, key) => pts.map((p, i) => (i ? 'L' : 'M') + X(i).toFixed(1) + ' ' + fy(p[key]).toFixed(1)).join(' ');
    const priceLine = line(YP, 'price'), sentLine = line(YS, 'sent');
    const area = priceLine + ' L' + X(N - 1).toFixed(1) + ' ' + (pad.t + ih) + ' L' + X(0).toFixed(1) + ' ' + (pad.t + ih) + ' Z';
    const every = R.every[iw < 440 ? 1 : 0];
    const ticks = [];
    for (let i = 0; i < N; i++) if ((N - 1 - i) % every === 0) ticks.push(i);
    const lastPoint = pts[N - 1];

    function onMove(e) {
      const rect = e.currentTarget.getBoundingClientRect();
      const cx = (e.touches ? e.touches[0].clientX : e.clientX) - rect.left;
      const i = Math.round(((cx - pad.l) / iw) * (N - 1));
      setHover(Math.max(0, Math.min(N - 1, i)));
    }
    const hp = hover != null ? pts[hover] : null;
    const tipLeft = hover != null ? Math.min(Math.max(X(hover) - 70, 4), w - 150) : 0;

    return h('section', { id: 'sec-grafik', className: 'card order-1 min-w-0 scroll-mt-28 p-4 sm:p-5' },
      h('div', { className: 'flex flex-wrap items-start justify-between gap-3' },
        h('div', null,
          h('p', { className: 'm-0 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, asset.sym + '/USD · Fiyat & Duygu'),
          h('div', { className: 'mt-1.5 flex items-baseline gap-3' },
            h('span', { className: 'font-heading text-[28px] font-semibold tabular-nums leading-none text-white' }, usd(live.price)),
            h('span', { className: 'flex items-center gap-0.5 text-[13px] font-semibold tabular-nums ' + (live.chg >= 0 ? 'text-buy-neon' : 'text-sell') }, live.chg >= 0 ? h(IUp, { className: 'h-3.5 w-3.5' }) : h(IDown, { className: 'h-3.5 w-3.5' }), pct(live.chg)),
            h('span', { className: 'font-mono text-[9px] uppercase tracking-[0.14em] ' + (live.live ? (live.stale ? 'text-hold' : 'text-buy-neon') : 'text-dim'), title: live.live ? (live.delayed ? 'Hisse fiyatı gecikmeli olabilir' : 'Canlı piyasa fiyatı') : 'Örnek (mock) fiyat' }, live.live ? (live.stale ? 'son bilinen' : live.delayed ? 'gecikmeli' : 'canlı') : 'mock'))),
        h('div', { role: 'group', 'aria-label': 'Zaman aralığı', className: 'flex gap-0.5 rounded-lg border border-ink-line bg-ink-deep p-0.5' },
          Object.keys(RANGES).map((k) => h('button', { key: k, type: 'button', 'aria-pressed': k === range, onClick: () => { setRange(k); setHover(null); },
            className: 'h-7 rounded-md border px-2.5 font-mono text-[11px] transition-colors ' + (k === range ? 'border-info/50 bg-info/15 text-link' : 'border-transparent text-muted hover:text-soft') }, k)))),
      h('div', { className: 'mt-3 flex gap-4 font-mono text-[10px] text-muted' },
        h('span', { className: 'flex items-center gap-1.5' }, h('span', { className: 'h-0.5 w-4 rounded bg-link' }), 'Fiyat'),
        h('span', { className: 'flex items-center gap-1.5' }, h('span', { className: 'h-0.5 w-4 rounded bg-buy-neon' }), 'Duygu Skoru (FinBERT)')),
      h('div', { ref: wrapRef, className: 'relative mt-2' },
        h('svg', { width: w, height: H, role: 'img', 'aria-label': asset.sym + ' fiyat ve duygu skoru grafiği. Güncel fiyat ' + usd(live.price) + ', duygu skoru ' + asset.score, className: 'block touch-pan-y select-none',
          onMouseMove: onMove, onTouchMove: onMove, onMouseLeave: () => setHover(null), onTouchEnd: () => setHover(null) },
          h('defs', null,
            h('linearGradient', { id: 'pa', x1: 0, y1: 0, x2: 0, y2: 1 }, h('stop', { offset: '0%', stopColor: '#0EA5E9', stopOpacity: 0.28 }), h('stop', { offset: '100%', stopColor: '#0EA5E9', stopOpacity: 0 }))),
          [0, 1, 2, 3, 4].map((k) => {
            const y = pad.t + (ih * k) / 4, pv = pmax - ((pmax - pmin) * k) / 4, sv = 100 - 25 * k;
            return h('g', { key: k },
              h('line', { x1: pad.l, x2: pad.l + iw, y1: y, y2: y, stroke: '#14274a', strokeOpacity: 0.7, strokeDasharray: k === 4 ? '' : '2 4' }),
              h('text', { x: pad.l - 8, y: y + 3, textAnchor: 'end', fontSize: 10, fontFamily: 'JetBrains Mono, monospace', fill: '#3b6a8a' }, axisUsd(pv)),
              h('text', { x: pad.l + iw + 8, y: y + 3, textAnchor: 'start', fontSize: 10, fontFamily: 'JetBrains Mono, monospace', fill: '#2f7a5c' }, sv));
          }),
          ticks.map((i) => h('text', { key: i, x: X(i), y: H - 8, textAnchor: i === 0 ? 'start' : i === N - 1 ? 'end' : 'middle', fontSize: 10, fontFamily: 'JetBrains Mono, monospace', fill: '#3b5278' }, xLabel(range, i, N, t0))),
          h('path', { d: area, fill: 'url(#pa)' }),
          h('path', { d: priceLine, fill: 'none', stroke: '#0EA5E9', strokeWidth: 1.8, strokeLinejoin: 'round' }),
          h('path', { d: sentLine, fill: 'none', stroke: '#00E676', strokeWidth: 1.8, strokeLinejoin: 'round' }),
          h('circle', { cx: X(N - 1), cy: YP(lastPoint.price), r: 3.5, fill: '#0EA5E9' }),
          h('circle', { cx: X(N - 1), cy: YS(lastPoint.sent), r: 3.5, fill: '#00E676' }),
          hp && h('g', null,
            h('line', { x1: X(hover), x2: X(hover), y1: pad.t, y2: pad.t + ih, stroke: '#8296b8', strokeOpacity: 0.5, strokeDasharray: '3 3' }),
            h('circle', { cx: X(hover), cy: YP(hp.price), r: 4, fill: '#0EA5E9', stroke: '#020817', strokeWidth: 2 }),
            h('circle', { cx: X(hover), cy: YS(hp.sent), r: 4, fill: '#00E676', stroke: '#020817', strokeWidth: 2 }))),
        hp && h('div', { className: 'pointer-events-none absolute top-2 z-10 w-[140px] rounded-lg border border-ink-strong bg-ink-field/95 px-3 py-2 font-mono text-[11px] shadow-xl', style: { left: tipLeft } },
          h('p', { className: 'm-0 text-muted' }, xLabel(range, hover, N, t0)),
          h('p', { className: 'm-0 mt-1 tabular-nums text-link' }, 'Fiyat ' + usd(hp.price)),
          h('p', { className: 'm-0 tabular-nums text-buy-neon' }, 'Duygu ' + Math.round(hp.sent)))));
  }

  /* ================= Duygu istatistik kutuları ================= */
function StatTiles({ asset }) {
    const total = asset.pos + asset.neg + asset.neu;
    const tiles = [
      ['Pozitif', Math.round((asset.pos / total) * 100) + '%', trNum(asset.pos) + ' mesaj', 'text-buy-neon'],
      ['Negatif', Math.round((asset.neg / total) * 100) + '%', trNum(asset.neg) + ' mesaj', 'text-sell'],
      ['Nötr', Math.round((asset.neu / total) * 100) + '%', trNum(asset.neu) + ' mesaj', 'text-hold'],
      ['Toplam Analiz', trNum(total), 'son 24 saat', 'text-link']
    ];
    return h('div', { className: 'order-4 grid min-w-0 grid-cols-2 gap-3 sm:grid-cols-4' },
      tiles.map(([k, v, sub, c]) => h('div', { key: k, className: 'card lift px-4 py-3.5' },
        h('p', { className: 'm-0 font-mono text-[10px] uppercase tracking-[0.18em] text-muted' }, k),
        h('p', { className: 'm-0 mt-2 font-heading text-[26px] font-semibold tabular-nums leading-none ' + c }, v),
        h('p', { className: 'm-0 mt-1.5 font-mono text-[10px] text-dim' }, sub))));
  }

  /* ================= Sinyal kartı ================= */
function SignalCard({ asset }) {
    const s = SIGNAL[asset.signal];
    return h('section', { id: 'sec-sinyal', className: 'order-2 min-w-0 scroll-mt-28 rounded-2xl border bg-gradient-to-b p-5 ' + s.card },
      h('p', { className: 'm-0 text-center font-mono text-[10px] uppercase tracking-[0.22em] text-muted' }, 'Trading Sinyali · ' + asset.sym),
      h('div', { key: asset.sym, className: 'fade-up mt-4 flex items-center justify-center gap-3' },
        h('span', { className: 'flex h-11 w-11 items-center justify-center rounded-full border ' + s.ring + ' ' + s.text }, h(s.Ico, { className: 'h-5 w-5' })),
        h('span', { className: 'font-heading text-[44px] font-bold leading-none ' + s.text }, s.word)),
      h('p', { className: 'm-0 mt-3 text-center font-mono text-[10px] uppercase tracking-[0.18em] ' + s.text }, s.sub),
      asset.diverge && h('p', { className: 'm-0 mt-3 rounded-md border border-hold/30 bg-hold/10 px-2.5 py-1.5 text-center text-[11px] leading-snug text-hold' }, 'Fiyat yükselirken duygu düşüyor: uyumsuzluk tespit edildi.'),
      h('div', { className: 'mt-4 grid grid-cols-3 gap-2 border-t border-white/[0.06] pt-4 text-center' },
        [[asset.conf + '%', 'Güven'], [asset.vol, 'Hacim'], [asset.horizon, 'Zaman']].map(([v, k]) =>
          h('div', { key: k }, h('p', { className: 'm-0 font-heading text-[16px] font-semibold tabular-nums text-white' }, v), h('p', { className: 'm-0 mt-0.5 font-mono text-[9px] uppercase tracking-[0.18em] text-muted' }, k)))),
      asset.levels && (asset.levels.target != null
        ? h('div', { className: 'mt-3 grid grid-cols-3 gap-2 text-center', title: (asset.levels.reasons || []).join(' · ') },
            [[usd(asset.levels.target), 'Hedef', 'text-buy-neon'], [usd(asset.levels.stop), 'Stop-Loss', 'text-sell'], ['1:' + asset.levels.rr, 'Risk/Getiri', 'text-white']].map(([v, k, c]) =>
              h('div', { key: k, className: 'rounded-md border border-white/[0.06] bg-black/20 px-1 py-2' }, h('p', { className: 'm-0 font-heading text-[13px] font-semibold tabular-nums ' + c }, v), h('p', { className: 'm-0 mt-0.5 font-mono text-[9px] uppercase tracking-[0.14em] text-muted' }, k))))
        : h('p', { className: 'm-0 mt-3 text-center font-mono text-[10px] text-muted' }, 'Net yön yok → hedef / stop üretilmedi')),
      asset.levels && h('p', { className: 'm-0 mt-2 text-center font-mono text-[9px] text-dim' }, 'Algoritmik sinyal · duygu + canlı fiyat'),
      h('p', { className: 'm-0 mt-4 text-center text-[10px] leading-snug text-dim' }, 'Karar destek çıktısıdır, yatırım tavsiyesi değildir.'));
  }

  /* ===== Gönderi metni + "TR'ye Çevir / Orijinal" düğmesi (yalnızca GÖSTERİM; FinBERT analizi orijinal metin üzerinde yapılır) ===== */
  const TR_CACHE = {};
  function fetchJsonTimeout(url, ms) {
    const ctl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timer = setTimeout(() => { try { if (ctl) ctl.abort(); } catch (e) { /* yoksay */ } }, ms);
    return fetch(url, ctl ? { signal: ctl.signal } : undefined).then((r) => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); }).finally(() => clearTimeout(timer));
  }
  /* Ücretsiz uç noktalar: önce Google Translate (gtx), olmazsa MyMemory. İkisi de tarayıcıdan doğrudan çağrılır. */
  async function translateToTR(text) {
    const q = String(text || '').trim().slice(0, 480);
    if (!q) return '';
    if (TR_CACHE[q]) return TR_CACHE[q];
    let out = '';
    try {
      const j = await fetchJsonTimeout('https://translate.googleapis.com/translate_a/single?client=gtx&sl=auto&tl=tr&dt=t&q=' + encodeURIComponent(q), 7000);
      if (Array.isArray(j) && Array.isArray(j[0])) out = j[0].map((x) => (Array.isArray(x) && x[0]) || '').join('');
    } catch (e) { out = ''; }
    if (!out) {
      const j = await fetchJsonTimeout('https://api.mymemory.translated.net/get?q=' + encodeURIComponent(q) + '&langpair=en|tr', 7000);
      const t = j && j.responseData && typeof j.responseData.translatedText === 'string' ? j.responseData.translatedText : '';
      if (!t || /MYMEMORY WARNING|QUERY LENGTH LIMIT|INVALID/i.test(t)) throw new Error('çeviri servisi yanıt vermedi');
      out = t;
    }
    out = out.trim();
    if (out) TR_CACHE[q] = out;
    return out;
  }

  function PostBody({ id, text, lang, textClass, rowClass, children }) {
    const body = typeof text === 'string' ? text : '';
    const [mode, setMode] = useState('orig');
    const [tr, setTr] = useState(TR_CACHE[body.trim().slice(0, 480)] || null);
    const [busy, setBusy] = useState(false);
    const [err, setErr] = useState('');
    const alive = useRef(true);
    useEffect(() => { alive.current = true; return () => { alive.current = false; }; }, []);
    const canTr = lang !== 'tr' && body.length > 0;
    async function toggle() {
      if (mode === 'tr') { setMode('orig'); return; }
      setErr('');
      if (tr) { setMode('tr'); return; }
      setBusy(true);
      try {
        const t = await translateToTR(body);
        if (!alive.current) return;
        if (t) { setTr(t); setMode('tr'); } else setErr('Çeviri alınamadı');
      } catch (e) { if (alive.current) setErr('Çeviri servisine ulaşılamadı'); }
      finally { if (alive.current) setBusy(false); }
    }
    return h(React.Fragment, null,
      h('p', { className: textClass, lang: mode === 'tr' ? 'tr' : undefined }, mode === 'tr' && tr ? tr : body),
      h('div', { className: rowClass },
        children,
        canTr && h('button', { type: 'button', onClick: toggle, disabled: busy, 'aria-pressed': mode === 'tr', title: mode === 'tr' ? 'Orijinal metni göster' : 'Metni Türkçe\'ye çevir (yalnızca gösterim, FinBERT etkilenmez)',
          className: 'ml-auto inline-flex items-center gap-1 rounded border border-link/30 bg-link/10 px-1.5 py-0.5 font-mono text-[10px] text-link transition-colors hover:bg-link/20 disabled:cursor-wait disabled:opacity-60' },
          busy ? 'Çevriliyor…' : mode === 'tr' ? 'Orijinal' : '🌐 TR\'ye Çevir'),
        err && h('span', { className: 'font-mono text-[10px] text-sell' }, err)));
  }

  /* ===== Gönderi kaynağı eşleştirme: GNEWS-X / Nitter / Syndication / RSSHub / twitter → "twitter" (X logosu + Twitter / X filtresi) ===== */
  const SRC_FILTERS = ['Tümü', 'Reddit', 'Twitter / X', 'Haber'];
  const SRC_KEY = { 'Reddit': 'reddit', 'Twitter / X': 'twitter', 'Haber': 'news' };
  const TW_WORDS = ['twitter', 'gnews-x', 'gnews_x', 'gnewsx', 'nitter', 'syndication', 'rsshub', 'x.com'];
  const TW_VIA = { 'google-news': 'GNEWS-X', 'gnews-x': 'GNEWS-X', syndication: 'Syndication', rsshub: 'RSSHub', nitter: 'Nitter', 'nitter-rss': 'Nitter', 'nitter-search': 'Nitter' };
  function postSource(p) {
    if (!p || typeof p !== 'object') return 'reddit';
    const s = String(p.source || '').toLowerCase(), via = String((p.meta && p.meta.via) || '').toLowerCase();
    const id = String(p.id || ''), url = String(p.url || '').toLowerCase();
    if (TW_WORDS.some((k) => s.indexOf(k) >= 0 || via.indexOf(k) >= 0) || via === 'google-news' || /^t_/.test(id) || /^https?:\/\/(www\.|mobile\.)?(x|twitter)\.com\//.test(url)) return 'twitter';
    if (s.indexOf('news') >= 0 || s === 'haber' || /^n_/.test(id)) return 'news';
    return 'reddit';
  }
  const twVia = (p) => TW_VIA[String((p && p.meta && p.meta.via) || '').toLowerCase()] || '';

  /* Canlı sosyal akış: GERÇEK Reddit / X gönderileri (backend toplar, FinBERT analiz eder). Sahte gönderi yoktur. */
  function SocialFeed({ asset, limit = 5 }) {
    const social = useLiveSocial();
    const [now, setNow] = useState(Date.now());
    useEffect(() => { const t = setInterval(() => setNow(Date.now()), 15000); return () => clearInterval(t); }, []);
    const [srcF, setSrcF] = useState('Tümü');
    const on = social.source === 'api';
    const list = Array.isArray(social.items) ? social.items : [];
    const bySrc = (p) => srcF === 'Tümü' || postSource(p) === SRC_KEY[srcF];
    const forAsset = on ? list.filter((p) => p && Array.isArray(p.symbols) && p.symbols.includes(asset.sym) && bySrc(p)) : [];
    // Kaynak filtresi seçiliyken bu varlık için eşleşme yoksa, o kaynağın tüm gönderileri gösterilir (ör. Twitter / X)
    const widened = on && srcF !== 'Tümü' && forAsset.length === 0;
    const all = widened ? list.filter((p) => p && bySrc(p)) : forAsset;
    const items = all.slice(0, limit);
    const cnt = { reddit: 0, twitter: 0, news: 0 };
    list.forEach((p) => { cnt[postSource(p)] += 1; });
    const st = social.status && social.status.sources ? social.status.sources : null;
    const why = !on ? 'Canlı akış için backend (FastAPI) çalışmalı. Sahte gönderi gösterilmez.'
      : list.length === 0 ? 'Toplayıcı çalışıyor ama henüz gönderi çekilemedi'
        + (st && st.reddit && typeof st.reddit.last_error === 'string' ? ' (Reddit: ' + st.reddit.last_error.slice(0, 70) + ')' : '') + '. Sağ üstten "Şimdi tara" ile deneyebilirsin.'
        : srcF !== 'Tümü' ? srcF + ' kaynağından henüz gönderi gelmedi.'
        : '$' + asset.sym + ' için son gönderilerde eşleşme yok. Etiketler: $' + asset.sym + ', #' + asset.name.toLowerCase().replace(/\s/g, '') + ', varlık adı.';
    return h('section', { id: 'sec-akis', className: 'card order-5 min-w-0 scroll-mt-28 overflow-hidden' },
      h('div', { className: 'flex items-center justify-between gap-3 border-b border-ink-line px-4 py-3 sm:px-5' },
        h('p', { className: 'm-0 flex items-center gap-2 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' },
          h(IActivity, { className: 'h-3.5 w-3.5 text-link' }), 'Sosyal medya akışı',
          on ? h('span', { className: 'flex items-center gap-1 text-buy-neon' }, h('span', { className: 'pulse-dot h-1.5 w-1.5 rounded-full bg-buy-neon' }), 'CANLI')
            : h('span', { className: 'flex items-center gap-1 text-dim' }, h('span', { className: 'h-1.5 w-1.5 rounded-full bg-[#475569]' }), 'ÇEVRİMDIŞI')),
        h('div', { className: 'flex items-center gap-2' },
          on && h('span', { className: 'hidden font-mono text-[10px] text-dim sm:inline' }, all.length + ' gönderi'),
          h(RefreshButton, { onClick: () => refreshAll({ force: true, signals: false, market: false }), label: 'Şimdi tara', title: 'Reddit/X\'i hemen tara ve FinBERT ile analiz et' }))),
      on && h('div', { className: 'flex flex-wrap items-center gap-x-3 gap-y-1.5 border-b border-ink-line px-4 py-2.5 sm:px-5' },
        h(Seg, { label: 'Kaynak filtresi', options: SRC_FILTERS, value: srcF, onChange: setSrcF }),
        h('span', { className: 'font-mono text-[10px] text-dim' }, 'Reddit ' + cnt.reddit + ' · Twitter / X ' + cnt.twitter + ' · Haber ' + cnt.news)),
      widened && items.length > 0 && h('p', { className: 'm-0 border-b border-ink-line px-4 py-2 font-mono text-[10px] text-hold sm:px-5' }, '$' + asset.sym + ' için ' + srcF + ' eşleşmesi yok; bu kaynağın tüm varlıklardaki son gönderileri gösteriliyor.'),
      items.length === 0
        ? h('p', { className: 'm-0 px-5 py-8 text-center text-[12.5px] leading-relaxed text-muted' }, why)
        : h('ul', { className: 'm-0 list-none p-0', 'aria-live': 'polite' },
          items.map((it, i) => h('li', { key: it.id, className: 'fade-up px-4 py-3.5 sm:px-5 ' + (i ? 'border-t border-ink-line' : '') },
            h('div', { className: 'flex flex-wrap items-center justify-between gap-2' },
              h('div', { className: 'flex min-w-0 items-center gap-2' },
                h('span', { className: 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-ink-line bg-ink-field text-white' }, postSource(it) === 'twitter' ? h(XIcon) : postSource(it) === 'news' ? h(INews, { className: 'h-4 w-4 text-link' }) : h(RedditIcon)),
                h('span', { className: 'truncate font-mono text-[12px] font-medium text-soft' }, postSource(it) === 'reddit' ? it.author : postSource(it) === 'twitter' ? (it.user || it.author || 'X') : it.author + ' · haber'),
                postSource(it) === 'twitter' && twVia(it) && h('span', { className: 'shrink-0 rounded border border-link/30 bg-link/10 px-1 py-px font-mono text-[9px] text-link', title: 'Bu tweet ' + twVia(it) + ' aktarımıyla toplandı' }, twVia(it)),
                h('span', { className: 'shrink-0 font-mono text-[10px] text-dim' }, '· ' + ageText(it.created_at, now))),
              h('div', { className: 'flex items-center gap-1.5' },
                (it.symbols || []).slice(0, 3).map((sy) => h('span', { key: sy, className: 'rounded border border-link/30 bg-link/10 px-1.5 py-0.5 font-mono text-[10px] font-medium text-link' }, '$' + sy)),
                h('span', { className: 'rounded border px-1.5 py-0.5 font-mono text-[10px] font-medium ' + (LABEL[it.label_tr] || ''), title: 'FinBERT güveni ' + Number(it.confidence || 0).toFixed(2) }, it.label_tr))),
            h(PostBody, { id: it.id, text: it.text, lang: it.language, textClass: 'm-0 mt-2 line-clamp-4 text-[13px] leading-relaxed text-slate-300', rowClass: 'm-0 mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-[10px] text-dim' },
              h('span', null, (it.engine === 'lexicon' ? 'Yedek analizör' : 'FinBERT') + ' güveni ' + Number(it.confidence || 0).toFixed(2)),
              Array.isArray(it.tags) && it.tags.length > 0 && h('span', null, it.tags.slice(0, 3).map((t) => '#' + t).join(' ')),
              it.url && h('a', { href: it.url, target: '_blank', rel: 'noopener noreferrer', className: 'inline-flex items-center gap-1 text-link hover:underline' }, h(IExternal, { className: 'h-3 w-3' }), 'Kaynağı aç'))))));
  }

  /* ================= Trend varlıklar ================= */
function TrendList({ market, sym, onSelect }) {
    const rows = ASSETS.slice().sort((a, b) => b.msgs - a.msgs).slice(0, 5);
    return h('section', { className: 'card order-6 min-w-0 overflow-hidden' },
      h('p', { className: 'm-0 flex items-center gap-2 border-b border-ink-line px-4 py-3 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, h(IActivity, { className: 'h-3.5 w-3.5 text-link' }), 'Trend varlıklar'),
      h('ul', { className: 'm-0 list-none p-0' },
        rows.map((a, i) => {
          const m = market.find((x) => x.sym === a.sym), up = m.chg >= 0;
          return h('li', { key: a.sym, className: i ? 'border-t border-ink-line' : '' },
            h('button', { type: 'button', onClick: () => onSelect(a.sym), 'aria-current': a.sym === sym, className: 'flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-white/[0.03] ' + (a.sym === sym ? 'bg-white/[0.035]' : '') },
              h('span', { className: 'w-3 font-mono text-[10px] text-dim' }, i + 1),
              h('span', { className: 'min-w-0 flex-1' },
                h('span', { className: 'block font-heading text-[14px] font-semibold text-white' }, a.sym),
                h('span', { className: 'block font-mono text-[10px] text-dim' }, (a.msgs / 1000).toFixed(1).replace('.', ',') + 'K mesaj')),
              h('span', { className: 'text-right' },
                h('span', { className: 'block font-heading text-[14px] font-semibold tabular-nums text-white' }, usd(m.price)),
                h('span', { className: 'flex items-center justify-end gap-1.5 font-mono text-[10px] tabular-nums ' + (up ? 'text-buy-neon' : 'text-sell') },
                  pct(m.chg), h('span', { className: 'h-1 rounded-full ' + (up ? 'bg-buy-neon' : 'bg-sell'), style: { width: Math.min(24, 5 + Math.abs(m.chg) * 3) + 'px' } })))));
        })));
  }

  /* ================= Ortak: gösterge kadranı ================= */
const ZONES = [['Çok Negatif', '#EF4444'], ['Negatif', '#F97316'], ['Nötr', '#F59E0B'], ['Pozitif', '#84CC16'], ['Çok Pozitif', '#10B981']];

  function GaugeDial({ value, legend }) {
    const [hz, setHz] = useState(null);
    const cx = 110, cy = 104, r = 82;
    const pt = (v) => { const a = Math.PI * (1 - v / 100); return [cx + r * Math.cos(a), cy - r * Math.sin(a)]; };
    const arc = (a, b) => { const p1 = pt(a), p2 = pt(b); return 'M' + p1[0].toFixed(2) + ' ' + p1[1].toFixed(2) + ' A' + r + ' ' + r + ' 0 0 1 ' + p2[0].toFixed(2) + ' ' + p2[1].toFixed(2); };
    const active = Math.min(4, Math.floor(value / 20));
    const t = { fontSize: 9, fontFamily: 'JetBrains Mono, monospace', fill: '#3b5278' };
    return h('div', null,
      h('div', { className: 'mx-auto w-full max-w-[260px]' },
        h('svg', { viewBox: '0 0 220 124', className: 'block w-full', role: 'img', 'aria-label': 'Korku ve açgözlülük göstergesi, değer ' + value },
          ZONES.map(([, c], i) => h('path', { key: i, d: arc(i * 20 + 1.2, i * 20 + 18.8), fill: 'none', stroke: c, strokeWidth: 12, strokeLinecap: 'round', opacity: i === active || hz === i ? 1 : 0.32, onMouseEnter: () => setHz(i), onMouseLeave: () => setHz(null), style: { cursor: 'default', transition: 'opacity .15s' } })),
          h('g', { style: { transformOrigin: cx + 'px ' + cy + 'px', transform: 'rotate(' + (-90 + value * 1.8) + 'deg)', transition: 'transform .9s cubic-bezier(.2,.8,.2,1)' } },
            h('line', { x1: cx, y1: cy, x2: cx, y2: cy - 64, stroke: '#ffffff', strokeWidth: 2, strokeLinecap: 'round' })),
          h('circle', { cx, cy, r: 6, fill: '#0b1626', stroke: '#ffffff', strokeWidth: 2 }),
          h('text', { x: cx - r, y: 120, textAnchor: 'middle', ...t }, '0'),
          h('text', { x: cx, y: 14, textAnchor: 'middle', ...t }, '50'),
          h('text', { x: cx + r, y: 120, textAnchor: 'middle', ...t }, '100'))),
      h('div', { className: 'text-center' },
        h('p', { className: 'm-0 font-heading text-[40px] font-bold tabular-nums leading-none', style: { color: scoreColor(value) } }, value),
        hz == null
          ? h('p', { className: 'm-0 mt-1.5 font-mono text-[11px] font-medium tracking-[0.14em]', style: { color: scoreColor(value) } }, scoreWord(value))
          : h('p', { className: 'm-0 mt-1.5 font-mono text-[11px] font-medium tracking-[0.14em]', style: { color: ZONES[hz][1] } }, ZONES[hz][0].toUpperCase() + ' · ' + hz * 20 + '–' + (hz * 20 + 20))),
      legend
        ? h('ul', { className: 'm-0 mt-4 flex list-none flex-wrap justify-center gap-x-3 gap-y-1 p-0 font-mono text-[9px]' }, ZONES.map(([n, c]) => h('li', { key: n, className: 'flex items-center gap-1', style: { color: c } }, h('span', { className: 'h-1.5 w-1.5 rounded-full', style: { background: c } }), n)))
        : h('div', { className: 'mt-3 flex justify-between font-mono text-[9px] uppercase tracking-[0.12em] text-dim' }, h('span', null, 'Aşırı korku'), h('span', null, 'Aşırı açgözlülük')));
  }

  /* Duygu skoru kadranı: backend'den (FinBERT) gelen canlı ortalama; API kapalıysa mock skor */
  function Gauge({ asset, live, api }) {
    const src = sourceInfo(live, api);
    return h('section', { className: 'card order-3 min-w-0 p-5' },
      h('div', { className: 'mb-3 flex items-center justify-between gap-2' },
        h('p', { className: 'm-0 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, 'Duygu Skoru · ' + asset.sym),
        h('span', { className: 'flex items-center gap-1.5 font-mono text-[9px] ' + src.tone, title: src.live ? 'Skor, FastAPI /api/sentiment/batch sonuçlarının ortalamasıdır' : 'FastAPI sunucusuna ulaşılamıyor: mock skor gösteriliyor' },
          h('span', { className: 'h-1.5 w-1.5 rounded-full bg-current ' + (src.live ? 'pulse-dot' : '') }), src.text)),
      h(GaugeDial, { value: scoreOf(live, asset) }),
      src.live && live.scores[asset.sym] && h('p', { className: 'm-0 mt-3 text-center font-mono text-[9px] text-dim' },
        live.scores[asset.sym].n + ' paylaşım analiz edildi · ' + live.scores[asset.sym].pos + ' pozitif · ' + live.scores[asset.sym].neg + ' negatif · ' + live.scores[asset.sym].neu + ' nötr'));
  }

  function DashboardPage({ market, live: liveScores, api, lm, ls, watch, sym, setSym, onEditWatch }) {
    const [tab, setTab] = useState('grafik');
    const wide = useMedia('(min-width: 1440px)');
    // Varlığın skoru canlı (FinBERT) ise grafik, sinyal kartı ve kadran aynı skoru kullanır; API kapalıysa mock skor.
    const base = ASSETS.find((a) => a.sym === sym);
    const sc = scoreOf(liveScores, base);
    const live = market.find((m) => m.sym === sym);
    // Canlı fiyat/24s değişim ve (varsa) algoritmik sinyal; yoksa mock değerler korunur.
    const ps = ls && ls.source === 'api' ? ls.by[sym] : null;
    const asset = { ...base, price: live.price, chg: live.chg, score: sc, signal: ps ? sigKeyOf(ps.signal) : sc === base.score ? base.signal : sigOf(sc) };
    if (ps) { asset.conf = ps.confidence; asset.horizon = ps.horizon; asset.levels = { target: ps.target_price, stop: ps.stop_loss, rr: ps.risk_reward, reasons: ps.reasons }; }
    function goto(id) {
      setTab(id);
      const el = document.getElementById('sec-' + id);
      if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    const col = 'contents lg:flex lg:min-w-0 lg:flex-col lg:gap-5';
    // lg: 2 sütun (grafik+akış | sinyal+gösterge+trend), 1440px+: 3 sütun (grafik+trend | akış | sinyal+gösterge)
    const columns = wide
      ? [[h(PriceSentimentChart, { key: 'c', asset, live }), h(StatTiles, { key: 't', asset }), h(TrendList, { key: 'r', market, sym, onSelect: setSym })],
         [h(SocialFeed, { key: 'f', asset, limit: 7 })],
         [h(SignalCard, { key: 's', asset }), h(Gauge, { key: 'g', asset, live: liveScores, api })]]
      : [[h(PriceSentimentChart, { key: 'c', asset, live }), h(StatTiles, { key: 't', asset }), h(SocialFeed, { key: 'f', asset })],
         [h(SignalCard, { key: 's', asset }), h(Gauge, { key: 'g', asset, live: liveScores, api }), h(TrendList, { key: 'r', market, sym, onSelect: setSym })]];
    return h(React.Fragment, null,
      h(AssetBar, { market, watch, sym, onSelect: setSym, onEdit: onEditWatch }),
      h('main', { className: 'page-w pb-12 pt-5 wide:pt-6' },
        h('div', { role: 'tablist', 'aria-label': 'Bölümler', className: 'mb-4 flex gap-1.5 lg:hidden' },
          [['grafik', 'Grafik'], ['sinyal', 'Sinyal'], ['akis', 'Akış']].map(([id, label]) =>
            h('button', { key: id, role: 'tab', type: 'button', 'aria-selected': tab === id, onClick: () => goto(id),
              className: 'h-8 rounded-lg border px-3.5 text-[12px] font-semibold transition-colors ' + (tab === id ? 'border-ink-strong bg-ink-active text-link' : 'border-transparent text-muted hover:text-soft') }, label))),
        h('div', { className: 'flex flex-col gap-5 lg:grid lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start wide:grid-cols-[minmax(0,1fr)_400px_340px]' },
          columns.map((c, i) => h('div', { key: i, className: col }, c)))));
  }

