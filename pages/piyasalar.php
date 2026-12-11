  /* ===== pages/piyasalar.php — Piyasa Analizi ve Varlık Kartları ===== */

  /* ================= PİYASALAR ================= */
const TOPICS = [['#Bitcoin', '8.4K', 1], ['#Dogecoin', '6.3K', 1], ['#NVDA', '5.2K', 1], ['#FED', '4.1K', 1], ['#Kripto', '3.8K', 1], ['#XRP', '3.6K', 1], ['#TSLA', '2.9K', 0], ['#Altseason', '2.4K', 1]];

  const RANK = { AL: 0, BEKLE: 1, SAT: 2 };

  function MarketsPage({ market, lm, ls, live: liveScores, onOpen }) {
    const [flt, setFlt] = useState('Tümü');
    const [sort, setSort] = useState('Duygu');
    const [view, setView] = useState('grid');
    const [q, setQ] = useState('');
    const social = useLiveSocial();
    // Trend konular: canlı akıştaki gerçek hashtag'ler ve $cashtag/sembol eşleşmeleri; akış yoksa örnek liste
    const topics = useMemo(() => {
      if (social.source !== 'api' || !social.items.length) return null;
      const c = {};
      social.items.forEach((p) => { p.tags.forEach((t) => { c['#' + t] = (c['#' + t] || 0) + 1; }); p.symbols.forEach((y) => { c['$' + y] = (c['$' + y] || 0) + 1; }); });
      return Object.keys(c).sort((a, b) => c[b] - c[a]).slice(0, 8).map((t) => [t, String(c[t]), 1]);
    }, [social]);
    const [kind, setKind] = useState('Tümü');
    const [sent, setSent] = useState('Tümü');
    // Etkin varlık: canlı fiyat, canlı (gerçek gönderi) skoru ve varsa algoritmik sinyal; yoksa mock değerler
    const liveSig = ls && ls.source === 'api' ? ls.by : null;
    const eff = ASSETS.map((a) => {
      const m = market.find((x) => x.sym === a.sym);
      const sc = m && m.score != null ? m.score : a.score;
      const ps = liveSig && liveSig[a.sym];
      const signal = ps ? sigKeyOf(ps.signal) : liveScores && liveScores.source === 'api' && liveScores.scores[a.sym] ? sigOf(sc) : a.signal;
      return { ...a, score: sc, signal, kind: kindOf(a.sym) };
    });
    const avg = Math.round(eff.reduce((s, a) => s + a.score, 0) / eff.length);
    const nAL = eff.filter((a) => sigName(a.signal) === 'AL').length;
    const nSAT = eff.filter((a) => sigName(a.signal) === 'SAT').length;
    const cmp = {
      'Duygu': (a, b) => b.score - a.score,
      'Değişim': (a, b) => b.chg - a.chg,
      'Hacim': (a, b) => b.volChg - a.volChg,
      'Sinyal': (a, b) => RANK[sigName(a.signal)] - RANK[sigName(b.signal)] || b.score - a.score
    }[sort];
    const rows = eff.filter((a) => (flt === 'Tümü' || sigName(a.signal) === flt) && matchAsset(a.sym, a.name, q) && (kind === 'Tümü' || a.kind === kind) && matchSent(a.score, sent)).sort(cmp);
    const live = (sym) => market.find((m) => m.sym === sym);

    const card = (a) => {
      const u = SIG_UI[sigName(a.signal)], m = live(a.sym), up = m.chg >= 0;
      return h('button', { key: a.sym, type: 'button', onClick: () => onOpen(a.sym), className: 'card lift flex min-w-0 flex-col gap-3.5 p-4 text-left' },
        h('div', { className: 'flex items-start justify-between gap-2' },
          h('div', { className: 'flex min-w-0 items-center gap-3' }, h(SymBadge, { a }),
            h('div', { className: 'min-w-0' }, h('p', { className: 'm-0 font-heading text-[15px] font-semibold leading-tight text-white' }, a.sym), h('p', { className: 'm-0 truncate font-mono text-[10px] text-dim' }, a.name))),
          h(SigPill, { name: sigName(a.signal) })),
        h('div', { className: 'flex items-baseline gap-2' },
          h('span', { className: 'font-heading text-[20px] font-semibold tabular-nums text-white' }, usd(m.price)),
          h('span', { className: 'flex items-center gap-0.5 text-[12px] font-semibold tabular-nums ' + (up ? 'text-buy-neon' : 'text-sell') }, up ? h(IUp, { className: 'h-3 w-3' }) : h(IDown, { className: 'h-3 w-3' }), Math.abs(m.chg).toFixed(1) + '%')),
        h('div', null,
          h('div', { className: 'flex justify-between font-mono text-[10px]' }, h('span', { className: 'uppercase tracking-[0.16em] text-muted' }, 'Duygu'), h('span', { className: u.text }, scoreLabel(a.score))),
          h('div', { className: 'mt-1.5 flex items-center gap-3' },
            h('div', { className: 'h-1.5 flex-1 overflow-hidden rounded-full bg-ink-line' }, h('div', { className: 'h-full rounded-full', style: { width: a.score + '%', background: u.bar, transition: 'width .6s ease' } })),
            h('span', { className: 'w-6 text-right text-[13px] font-semibold tabular-nums text-white' }, a.score))),
        h('div', { className: 'flex items-center justify-between border-t border-ink-line pt-3 font-mono text-[10px]' },
          h('span', { className: 'flex items-center gap-1.5 text-soft' }, h(IMsg, { className: 'h-3 w-3' }), fmtK(a.msgs)),
          h('span', { className: a.volChg >= 0 ? 'text-buy-neon' : 'text-sell' }, signed(a.volChg) + '% hacim')));
    };

    const rowItem = (a) => {
      const u = SIG_UI[sigName(a.signal)], m = live(a.sym), up = m.chg >= 0;
      return h('button', { key: a.sym, type: 'button', onClick: () => onOpen(a.sym), className: 'card flex w-full flex-wrap items-center gap-x-5 gap-y-2 px-4 py-3 text-left transition-colors hover:border-ink-strong' },
        h('div', { className: 'flex w-[150px] items-center gap-3' }, h(SymBadge, { a }), h('div', null, h('p', { className: 'm-0 font-heading text-[14px] font-semibold text-white' }, a.sym), h('p', { className: 'm-0 font-mono text-[10px] text-dim' }, a.name))),
        h('div', { className: 'w-[120px]' }, h('p', { className: 'm-0 font-heading text-[15px] font-semibold tabular-nums text-white' }, usd(m.price)), h('p', { className: 'm-0 font-mono text-[10px] tabular-nums ' + (up ? 'text-buy-neon' : 'text-sell') }, pct(m.chg))),
        h('div', { className: 'flex min-w-[160px] flex-1 items-center gap-3' }, h('div', { className: 'h-1.5 flex-1 overflow-hidden rounded-full bg-ink-line' }, h('div', { className: 'h-full rounded-full', style: { width: a.score + '%', background: u.bar } })), h('span', { className: 'w-6 text-right text-[13px] font-semibold tabular-nums text-white' }, a.score)),
        h(SigPill, { name: sigName(a.signal) }),
        h('span', { className: 'flex w-[56px] items-center gap-1.5 font-mono text-[10px] text-soft' }, h(IMsg, { className: 'h-3 w-3' }), fmtK(a.msgs)),
        h('span', { className: 'w-[72px] text-right font-mono text-[10px] ' + (a.volChg >= 0 ? 'text-buy-neon' : 'text-sell') }, signed(a.volChg) + '% hacim'));
    };

    return h('div', { className: 'fade-up' },
      h(PageHeader, { Ico: IBars, tone: 'border-link/30 bg-link/10 text-link', title: 'Piyasa Analizi', sub: 'Sosyal medya duygu endeksi · ' + ASSETS.length + ' varlık', right: h(RefreshButton, { onClick: () => refreshAll({ force: true }), label: 'Yenile' }) }),
      h('p', { className: 'm-0 -mt-3 mb-4 flex items-center gap-1.5 font-mono text-[10px] ' + priceSourceInfo(lm).tone }, h('span', { className: 'h-1.5 w-1.5 rounded-full ' + (priceSourceInfo(lm).live ? 'bg-buy-neon' : 'bg-[#475569]') }), priceSourceInfo(lm).text + (lm && lm.source === 'api' && lm.delayedCount ? ' · hisseler gecikmeli olabilir' : '')),
      h('div', { className: 'grid gap-4 md:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_210px_200px] wide:grid-cols-[minmax(0,1fr)_260px_260px]' },
        h('div', { className: 'grid grid-cols-2 gap-4 md:col-span-2 lg:col-span-1' },
          h(Kpi, { label: 'Genel Duygu', value: avg, sub: scoreLabel(avg), color: scoreColor(avg) }),
          h(Kpi, { label: 'Toplam Mesaj', value: '38.3K', sub: 'son 24 saat', color: '#0EA5E9' }),
          h(Kpi, { label: 'AL Sinyali', value: nAL, sub: nAL + ' varlık', color: '#00E676' }),
          h(Kpi, { label: 'SAT Sinyali', value: nSAT, sub: nSAT + ' varlık', color: '#F43F5E' })),
        h('section', { className: 'card p-4' },
          h('p', { className: 'm-0 mb-3 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, 'Duygu Skoru'),
          h(GaugeDial, { value: avg })),
        h('section', { className: 'card min-w-0 overflow-hidden' },
          h(CardTitle, { Ico: IFlame, right: topics ? 'canlı · gönderi sayısı' : 'örnek' }, 'Trend konular'),
          h('ul', { className: 'm-0 list-none p-0' },
            (topics || TOPICS).map(([t, n, up], i) => h('li', { key: t, className: 'flex items-center justify-between px-4 py-[7px] text-[12px] ' + (i ? 'border-t border-ink-line' : '') },
              h('span', { className: 'text-soft' }, t),
              h('span', { className: 'flex items-center gap-1.5 font-mono text-[11px] tabular-nums text-soft' }, n, up ? h(IUp, { className: 'h-3 w-3 text-buy-neon' }) : null)))))),
      h('div', { className: 'mt-6 flex flex-wrap items-center justify-between gap-3' },
        h('div', { className: 'flex flex-wrap items-center gap-3' },
          h(SearchBox, { value: q, onChange: setQ, label: 'Varlık ara', placeholder: 'BTC, Ethereum…' }),
          h(Seg, { label: 'Tür filtresi', options: ['Tümü', 'Kripto', 'Hisse'], value: kind, onChange: setKind }),
          h(Seg, { label: 'Duygu filtresi', options: ['Tümü', 'Pozitif', 'Negatif'], value: sent, onChange: setSent }),
          h(Seg, { label: 'Sinyal filtresi', options: ['Tümü', 'AL', 'SAT', 'BEKLE'], value: flt, onChange: setFlt }),
          h('span', { className: 'font-mono text-[10px] text-dim' }, 'Sırala:'),
          h(Seg, { label: 'Sıralama', options: ['Duygu', 'Değişim', 'Hacim', 'Sinyal'], value: sort, onChange: setSort })),
        h('div', { className: 'flex items-center gap-3' },
          h('div', { role: 'group', 'aria-label': 'Görünüm', className: 'flex gap-0.5 rounded-lg border border-ink-line bg-ink-deep p-0.5' },
            [['grid', IGridView, 'Kart görünümü'], ['list', IList, 'Liste görünümü']].map(([k, Ico, l]) => h('button', { key: k, type: 'button', 'aria-label': l, 'aria-pressed': view === k, onClick: () => setView(k),
              className: 'flex h-7 w-8 items-center justify-center rounded-md border transition-colors ' + (view === k ? 'border-info/50 bg-info/15 text-link' : 'border-transparent text-muted hover:text-soft') }, h(Ico, { className: 'h-4 w-4' })))),
          h('span', { className: 'font-mono text-[10px] text-dim' }, rows.length + ' varlık'))),
      rows.length === 0
        ? h('p', { className: 'card mt-4 px-4 py-8 text-center text-[13px] text-muted' }, 'Bu arama / filtrelerle eşleşen varlık yok.')
        : view === 'grid'
          ? h('div', { key: flt + sort + kind + sent + q, className: 'fade-up mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 ultra:grid-cols-6' }, rows.map(card))
          : h('div', { key: flt + sort + kind + sent + q, className: 'fade-up mt-4 flex flex-col gap-2.5' }, rows.map(rowItem)));
  }

