  /* ===== pages/endeks.php — Duygu Endeksi: tarihçe grafiği, hacim çubukları, olaylar ===== */

  /* ================= ENDEKS ================= */
const EVENTS = [
    ['24 Tem', 'NÖTR', 'FED faiz kararı açıklandı — beklenti dahilinde'],
    ['22 Tem', 'POZİTİF', 'Bitcoin ETF günlük alım rekoru kırıldı: $486M'],
    ['20 Tem', 'NEGATİF', 'Kripto piyasası düzenleyici haber ile geriledi'],
    ['18 Tem', 'POZİTİF', 'NVIDIA rekor çeyrek karı açıkladı'],
    ['15 Tem', 'NEGATİF', 'Stablecoin rezerv endişeleri sosyal medyada yükseldi']
  ];

  const HIST = { '7G': { N: 29, days: 7, start: 58, amp: 4 }, '30G': { N: 31, days: 30, start: 41, amp: 7 }, '90G': { N: 46, days: 90, start: 33, amp: 9 } };

  const MONO = 'JetBrains Mono, monospace';

  function IndexHistory({ now }) {
    const [range, setRange] = useState('30G');
    const [hover, setHover] = useState(null);
    const [ref, w] = useWidth();
    const c = HIST[range], N = c.N;
    const data = useMemo(() => bridgeSeries('idx' + range, N, c.start, now, c.amp), [range, now]);
    const H = w >= 560 ? 280 : 230, pad = { l: 34, r: 12, t: 10, b: 24 };
    const iw = Math.max(100, w - pad.l - pad.r), ih = H - pad.t - pad.b;
    const X = (i) => pad.l + (i * iw) / (N - 1), Y = (v) => pad.t + (1 - v / 100) * ih;
    const ln = data.map((v, i) => (i ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(v).toFixed(1)).join(' ');
    const area = ln + ' L' + X(N - 1).toFixed(1) + ' ' + (pad.t + ih) + ' L' + pad.l + ' ' + (pad.t + ih) + ' Z';
    const lab = (i) => (i === N - 1 ? 'Bugün' : '-' + Math.round(((N - 1 - i) * c.days) / (N - 1)) + 'g');
    const ticks = [0, 1, 2, 3, 4].map((k) => Math.round((k * (N - 1)) / 4));
    function onMove(e) {
      const rect = e.currentTarget.getBoundingClientRect();
      const x = (e.touches ? e.touches[0].clientX : e.clientX) - rect.left;
      setHover(Math.max(0, Math.min(N - 1, Math.round(((x - pad.l) / iw) * (N - 1)))));
    }
    return h('section', { className: 'card min-w-0 p-4 sm:p-5' },
      h('div', { className: 'flex flex-wrap items-start justify-between gap-3' },
        h('div', null,
          h('p', { className: 'm-0 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, 'Endeks geçmişi'),
          h('p', { className: 'm-0 mt-1.5 flex items-baseline gap-2' },
            h('span', { className: 'font-heading text-[28px] font-semibold tabular-nums leading-none text-buy-neon' }, now),
            h('span', { className: 'text-[12px] font-semibold text-buy-neon' }, '+4 bugün'))),
        h(Seg, { label: 'Zaman aralığı', options: ['7G', '30G', '90G'], value: range, onChange: (r) => { setRange(r); setHover(null); } })),
      h('div', { ref, className: 'relative mt-3' },
        h('svg', { width: w, height: H, role: 'img', 'aria-label': 'Duygu endeksi geçmişi, güncel değer ' + now, className: 'block touch-pan-y select-none', onMouseMove: onMove, onTouchMove: onMove, onMouseLeave: () => setHover(null), onTouchEnd: () => setHover(null) },
          h('defs', null, h('linearGradient', { id: 'ih', x1: 0, y1: 0, x2: 0, y2: 1 }, h('stop', { offset: '0%', stopColor: '#F59E0B', stopOpacity: 0.3 }), h('stop', { offset: '100%', stopColor: '#F59E0B', stopOpacity: 0 }))),
          [0, 25, 50, 75, 100].map((v) => h('g', { key: v },
            h('line', { x1: pad.l, x2: pad.l + iw, y1: Y(v), y2: Y(v), stroke: '#14274a', strokeOpacity: 0.8, strokeDasharray: v === 0 ? '' : '2 4' }),
            h('text', { x: pad.l - 8, y: Y(v) + 3, textAnchor: 'end', fontSize: 10, fontFamily: MONO, fill: '#3b5278' }, v))),
          ticks.map((i) => h('text', { key: i, x: X(i), y: H - 7, textAnchor: i === 0 ? 'start' : i === N - 1 ? 'end' : 'middle', fontSize: 10, fontFamily: MONO, fill: '#3b5278' }, lab(i))),
          h('path', { d: area, fill: 'url(#ih)' }),
          h('path', { d: ln, fill: 'none', stroke: '#F59E0B', strokeWidth: 2, strokeLinejoin: 'round' }),
          h('circle', { cx: X(N - 1), cy: Y(data[N - 1]), r: 3.5, fill: '#F59E0B' }),
          hover != null && h('g', null, h('line', { x1: X(hover), x2: X(hover), y1: pad.t, y2: pad.t + ih, stroke: '#8296b8', strokeOpacity: 0.5, strokeDasharray: '3 3' }), h('circle', { cx: X(hover), cy: Y(data[hover]), r: 4, fill: '#F59E0B', stroke: '#020817', strokeWidth: 2 }))),
        hover != null && h('div', { className: 'pointer-events-none absolute top-1 z-10 rounded-lg border border-ink-strong bg-ink-field/95 px-3 py-1.5 font-mono text-[11px] shadow-xl', style: { left: Math.min(Math.max(X(hover) - 40, 4), w - 96) } },
          h('span', { className: 'text-muted' }, lab(hover) + ' · '), h('span', { className: 'tabular-nums text-hold' }, Math.round(data[hover])))));
  }

  function VolumeBars({ now }) {
    const [hover, setHover] = useState(null);
    const [ref, w] = useWidth();
    const data = useMemo(() => { const r = rng('vol'); return Array.from({ length: 12 }, (_, i) => { const b = Math.exp(-Math.pow((i - 8) / 4, 2)); return { x: Math.round(350 + b * 500 + r() * 250), rd: Math.round(500 + b * 1300 + r() * 400) }; }); }, []);
    const H = w >= 560 ? 280 : 230, pad = { l: 38, r: 8, t: 10, b: 24 };
    const iw = Math.max(100, w - pad.l - pad.r), ih = H - pad.t - pad.b;
    const top = Math.max.apply(null, data.map((d) => Math.max(d.x, d.rd)));
    const yMax = Math.ceil(top / 500) * 500;
    const Y = (v) => pad.t + (1 - v / yMax) * ih;
    const bw = iw / data.length, barW = Math.min(11, bw * 0.34);
    const hourOf = (i) => String((new Date(now).getHours() - (11 - i) * 2 + 48) % 24).padStart(2, '0');
    const yTicks = []; for (let v = 0; v <= yMax; v += 500) yTicks.push(v);
    return h('section', { className: 'card min-w-0 p-4 sm:p-5' },
      h('p', { className: 'm-0 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, 'Sosyal medya hacmi · son 24 saat'),
      h('div', { className: 'mt-2 flex gap-4 font-mono text-[10px] text-soft' },
        h('span', { className: 'flex items-center gap-1.5' }, h(XIcon), 'X/Twitter', h('span', { className: 'h-2 w-2 rounded-sm', style: { background: '#0EA5E9' } })),
        h('span', { className: 'flex items-center gap-1.5' }, h(IMsg, { className: 'h-3 w-3 text-[#F97316]' }), 'Reddit', h('span', { className: 'h-2 w-2 rounded-sm', style: { background: '#F97316' } }))),
      h('div', { ref, className: 'relative mt-2' },
        h('svg', { width: w, height: H, role: 'img', 'aria-label': 'X ve Reddit mesaj hacmi çubuk grafiği', className: 'block select-none', onMouseLeave: () => setHover(null) },
          yTicks.map((v) => h('g', { key: v },
            h('line', { x1: pad.l, x2: pad.l + iw, y1: Y(v), y2: Y(v), stroke: '#14274a', strokeOpacity: 0.8, strokeDasharray: v === 0 ? '' : '2 4' }),
            h('text', { x: pad.l - 6, y: Y(v) + 3, textAnchor: 'end', fontSize: 10, fontFamily: MONO, fill: '#3b5278' }, (v / 1000).toFixed(1) + 'k'))),
          data.map((d, i) => {
            const cx = pad.l + bw * i + bw / 2;
            return h('g', { key: i, onMouseEnter: () => setHover(i), onTouchStart: () => setHover(i) },
              h('rect', { x: pad.l + bw * i, y: pad.t, width: bw, height: ih, fill: hover === i ? '#ffffff' : 'transparent', fillOpacity: 0.03 }),
              h('rect', { x: cx - barW - 1, y: Y(d.x), width: barW, height: pad.t + ih - Y(d.x), rx: 2, fill: '#0EA5E9' }),
              h('rect', { x: cx + 1, y: Y(d.rd), width: barW, height: pad.t + ih - Y(d.rd), rx: 2, fill: '#F97316' }),
              i % 2 === 0 && h('text', { x: cx, y: H - 7, textAnchor: 'middle', fontSize: 10, fontFamily: MONO, fill: '#3b5278' }, hourOf(i)));
          })),
        hover != null && h('div', { className: 'pointer-events-none absolute top-1 z-10 rounded-lg border border-ink-strong bg-ink-field/95 px-3 py-1.5 font-mono text-[11px] shadow-xl', style: { left: Math.min(Math.max(pad.l + bw * hover - 30, 4), w - 130) } },
          h('p', { className: 'm-0 text-muted' }, hourOf(hover) + ':00'),
          h('p', { className: 'm-0 tabular-nums text-link' }, 'X ' + trNum(data[hover].x)),
          h('p', { className: 'm-0 tabular-nums', style: { color: '#F97316' } }, 'Reddit ' + trNum(data[hover].rd)))));
  }

  function IndexPage({ onOpen, live, api }) {
    // Piyasa duygu skoru: FinBERT sonuçlarının mesaj hacmine göre ağırlıklı ortalaması (gerçek gönderi/API yoksa mock 74)
    const src = sourceInfo(live, api);
    const NOW = live && live.avg != null ? live.avg : 74;
    const sorted = ASSETS.map((a) => ({ ...a, score: scoreOf(live, a), signal: sigOf(scoreOf(live, a)) })).sort((a, b) => b.score - a.score);
    const cmpRows = [['Dün', 70], ['1 Hafta', 58], ['1 Ay', 41]];
    return h('div', { className: 'fade-up' },
      h(PageHeader, { Ico: IActivity, tone: 'border-hold/30 bg-hold/10 text-hold', title: 'Duygu Endeksi', sub: 'Sosyal medya tabanlı piyasa duygu ölçümü · anlık', right: h(RefreshButton, { onClick: () => refreshAll(), label: 'Yenile' }) }),
      h('div', { className: 'grid gap-4 lg:grid-cols-[300px_minmax(0,1fr)] xl:grid-cols-[300px_minmax(0,1fr)_280px] wide:grid-cols-[340px_minmax(0,1fr)_340px]' },
        h('section', { className: 'card p-5' },
          h('p', { className: 'm-0 mb-3 text-center font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, 'Anlık endeks'),
          h(GaugeDial, { value: NOW, legend: true }),
          h('p', { className: 'm-0 mt-3 text-center font-mono text-[9px] text-dim' }, 'Etkileşim ağırlıklı skor'),
          h('p', { className: 'm-0 mt-1.5 flex items-center justify-center gap-1.5 text-center font-mono text-[9px] ' + src.tone, title: src.live ? 'FastAPI /api/social/scores: gerçek Reddit/X gönderilerinin FinBERT ortalaması' : 'FastAPI sunucusuna ulaşılamıyor: mock skor' },
            h('span', { className: 'h-1.5 w-1.5 rounded-full bg-current ' + (src.live ? 'pulse-dot' : '') }), src.text + (src.live ? ' · ' + live.n + ' paylaşım' : '')),
          h('div', { className: 'mt-4 grid grid-cols-3 gap-2 border-t border-ink-line pt-4 text-center' },
            cmpRows.map(([k, v]) => h('div', { key: k },
              h('p', { className: 'm-0 font-mono text-[9px] uppercase tracking-[0.16em] text-muted' }, k),
              h('p', { className: 'm-0 mt-1 font-heading text-[22px] font-semibold tabular-nums', style: { color: scoreColor(v) } }, v),
              h('p', { className: 'm-0 font-mono text-[10px] text-buy-neon' }, signed(NOW - v)))))),
        h('section', { className: 'card min-w-0 overflow-hidden' },
          h(CardTitle, { Ico: IFlame, right: ASSETS.length + ' varlık' }, 'Varlık bazlı duygu'),
          h('ul', { className: 'm-0 list-none p-0' },
            sorted.map((a) => {
              const n = sigName(a.signal), u = SIG_UI[n];
              return h('li', { key: a.sym },
                h('button', { type: 'button', onClick: () => onOpen(a.sym), title: a.name + ' · duygu ' + a.score + ' · ' + signed(a.delta) + ' (dün) · ' + fmtK(a.msgs) + ' mesaj', className: 'flex w-full items-center gap-3 px-4 py-[9px] text-left transition-colors hover:bg-white/[0.03]' },
                  h(SymBadge, { a, small: true }),
                  h('span', { className: 'w-11 shrink-0 font-heading text-[13px] font-semibold text-white' }, a.sym),
                  h('span', { className: 'h-2 min-w-0 flex-1 overflow-hidden rounded-full bg-ink-line' }, h('span', { className: 'block h-full rounded-full', style: { width: a.score + '%', background: u.bar, transition: 'width .6s ease' } })),
                  h('span', { className: 'w-7 shrink-0 text-right font-mono text-[12px] font-semibold tabular-nums ' + u.text }, a.score),
                  h('span', { className: 'hidden w-8 shrink-0 text-right font-mono text-[11px] tabular-nums sm:block ' + (a.delta >= 0 ? 'text-buy-neon' : 'text-sell') }, signed(a.delta)),
                  h('span', { className: 'w-[64px] shrink-0 text-right' }, h(SigPill, { name: n }))));
            }))),
        h('section', { className: 'card min-w-0 overflow-hidden lg:col-span-2 xl:col-span-1' },
          h(CardTitle, { Ico: IActivity }, 'Piyasa olayları'),
          h('ul', { className: 'm-0 list-none p-0' },
            EVENTS.map(([d, lbl, t], i) => h('li', { key: t, className: 'px-4 py-3 ' + (i ? 'border-t border-ink-line' : '') },
              h('div', { className: 'flex items-center justify-between gap-2' },
                h('span', { className: 'font-mono text-[10px] text-dim' }, d),
                h('span', { className: 'rounded border px-1.5 py-0.5 font-mono text-[10px] font-medium ' + LABEL[lbl] }, lbl)),
              h('p', { className: 'm-0 mt-1.5 text-[12px] leading-snug text-slate-300' }, t)))))),
      h('div', { className: 'mt-4 grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] wide:grid-cols-[minmax(0,1.8fr)_minmax(0,1fr)]' },
        h(IndexHistory, { now: NOW }),
        h(VolumeBars, { now: Date.now() })));
  }

