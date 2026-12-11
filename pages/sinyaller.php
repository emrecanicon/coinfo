  /* ===== pages/sinyaller.php — Yalnızca CANLI algoritmik sinyaller (/api/signals/latest). Örnek (mock) geçmiş yoktur. ===== */

    /* ---------- Canlı sinyal görünümü ---------- */
  const fmtAgo = (ts) => { const s = Math.max(0, Math.round((Date.now() - ts) / 1000)); return s < 45 ? 'şimdi' : s < 3600 ? Math.round(s / 60) + ' dk önce' : Math.round(s / 3600) + ' sa önce'; };

  function LiveSignalCard({ x }) {
    const u = SIG_UI[sigName(x.signal)], up = x.change_pct >= 0;
    return h('article', { className: 'card lift p-4', title: (x.reasons || []).join(' · ') },
      h('div', { className: 'flex items-center justify-between gap-2' },
        h('div', { className: 'flex items-center gap-2.5' },
          h('span', { className: 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border font-mono text-[11px] font-semibold ' + u.box + ' ' + u.text }, x.symbol.slice(0, 2)),
          h('div', null, h('p', { className: 'm-0 font-heading text-[14px] font-semibold text-white' }, x.symbol), h('p', { className: 'm-0 text-[10px] text-muted' }, x.name))),
        h('span', { className: 'inline-flex items-center gap-1 rounded-md border px-2 py-1 font-mono text-[10px] font-semibold ' + u.box + ' ' + u.text }, h(u.Ico, { className: 'h-3 w-3' }), x.signal)),
      h('div', { className: 'mt-3 flex items-baseline justify-between' },
        h('span', { className: 'font-heading text-[20px] font-semibold tabular-nums text-white' }, usd(x.price)),
        h('span', { className: 'font-mono text-[11px] font-semibold tabular-nums ' + (up ? 'text-buy-neon' : 'text-sell') }, pct(x.change_pct))),
      h('div', { className: 'mt-3' },
        h('div', { className: 'flex justify-between font-mono text-[9px] uppercase tracking-[0.16em] text-muted' }, h('span', null, 'Güven'), h('span', { className: 'text-white' }, '%' + x.confidence)),
        h('div', { className: 'mt-1 h-1.5 overflow-hidden rounded-full bg-ink-deep' }, h('div', { className: 'h-full rounded-full', style: { width: x.confidence + '%', background: u.bar } }))),
      h('div', { className: 'mt-3 grid grid-cols-3 gap-2 text-center font-mono text-[10px]' },
        [[x.target_price != null ? usd(x.target_price) : '—', 'Hedef', 'text-buy-neon'], [x.stop_loss != null ? usd(x.stop_loss) : '—', 'Stop', 'text-sell'], [x.sentiment_score != null ? Math.round(x.sentiment_score) : '—', 'Duygu', 'text-link']].map(([v, k, c]) =>
          h('div', { key: k, className: 'rounded-md border border-ink-line bg-ink-deep px-1 py-1.5' }, h('p', { className: 'm-0 text-[12px] font-semibold tabular-nums ' + c }, v), h('p', { className: 'm-0 mt-0.5 text-[9px] uppercase tracking-[0.14em] text-muted' }, k)))));
  }

  function LiveSignalsView({ ls, lm, top }) {
    const [fa, setFa] = useState('Tümü');
    const [ft, setFt] = useState('Tümü');
    const [q, setQ] = useState('');
    const [kind, setKind] = useState('Tümü');
    const [sent, setSent] = useState('Tümü');
    const all = ls.items;
    const rows = all.filter((x) => (fa === 'Tümü' || x.symbol === fa) && (ft === 'Tümü' || sigName(x.signal) === ft) && matchAsset(x.symbol, x.name, q)
      && (kind === 'Tümü' || kindOf(x.symbol) === kind) && (sent === 'Tümü' || (x.sentiment_score != null && matchSent(x.sentiment_score, sent))));
    const nAL = all.filter((x) => sigName(x.signal) === 'AL').length, nSAT = all.filter((x) => sigName(x.signal) === 'SAT').length;
    const avgConf = all.length ? Math.round(all.reduce((t, x) => t + x.confidence, 0) / all.length) + '%' : '—';
    const th = 'px-4 py-3 text-left font-mono text-[10px] font-normal uppercase tracking-[0.18em] text-muted';
    return h('div', { className: 'fade-up' },
      h(PageHeader, { Ico: IZap, tone: 'border-buy/30 bg-buy/10 text-buy-neon', title: 'Canlı Sinyaller', sub: 'FinBERT duygu skoru + canlı fiyat', right: h(RefreshButton, { onClick: () => refreshAll({ force: true }), label: 'Yenile' }) }),
      top,
      h('div', { className: 'grid grid-cols-2 gap-4 lg:grid-cols-4' },
        h(Kpi, { label: 'Aktif Sinyal', value: all.length, sub: ls.sentimentSymbols + ' varlıkta duygu verisi', color: '#0EA5E9' }),
        h(Kpi, { label: 'AL / Güçlü AL', value: nAL, color: '#00E676' }),
        h(Kpi, { label: 'SAT / Güçlü SAT', value: nSAT, color: '#EF4444' }),
        h(Kpi, { label: 'Ortalama Güven', value: avgConf, sub: 'güncelleme: ' + fmtAgo(ls.updatedAt), color: '#A78BFA' })),
      h('div', { className: 'mt-5 flex flex-wrap items-center gap-3' },
        h('span', { className: 'flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-[0.18em] text-muted' }, h(IFilter, { className: 'h-3.5 w-3.5' }), 'Filtre'),
        h(SearchBox, { value: q, onChange: setQ, label: 'Varlık ara', placeholder: 'Varlık ara…' }),
        h(Seg, { label: 'Tür filtresi', options: ['Tümü', 'Kripto', 'Hisse'], value: kind, onChange: setKind }),
        h(Seg, { label: 'Duygu filtresi', options: ['Tümü', 'Pozitif', 'Negatif'], value: sent, onChange: setSent }),
        h(Seg, { label: 'Sinyal tipi', options: ['Tümü', 'AL', 'SAT', 'BEKLE'], value: ft, onChange: setFt }),
        h('span', { className: 'ml-auto font-mono text-[10px] text-dim' }, rows.length + ' sonuç')),
      rows.length === 0
        ? h('div', { className: 'card mt-4 px-4 py-10 text-center text-[13px] text-muted' }, 'Bu filtrelerle eşleşen sinyal yok.')
        : h('div', { className: 'mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 wide:grid-cols-4' }, rows.map((x) => h(LiveSignalCard, { key: x.symbol, x }))),
      rows.length > 0 && h('div', { className: 'card mt-5 overflow-hidden' },
        h('div', { className: 'overflow-x-auto' },
          h('table', { className: 'w-full min-w-[860px] border-collapse' },
            h('thead', null, h('tr', { className: 'border-b border-ink-line' }, ['Varlık', 'Sinyal', 'Güven', 'Fiyat', '24s', 'Duygu', 'Hedef', 'Stop-Loss', 'R/G', 'Kaynak'].map((c) => h('th', { key: c, scope: 'col', className: th }, c)))),
            h('tbody', null, rows.map((x, i) => {
              const u = SIG_UI[sigName(x.signal)];
              const td = 'px-4 py-3.5 text-[12px] tabular-nums text-slate-200';
              return h('tr', { key: x.symbol, className: 'transition-colors hover:bg-white/[0.02] ' + (i ? 'border-t border-ink-line' : '') },
                h('td', { className: 'px-4 py-3.5 font-heading text-[13px] font-semibold text-white' }, x.symbol),
                h('td', { className: 'px-4 py-3.5' }, h('span', { className: 'inline-flex items-center gap-1.5 font-mono text-[11px] font-semibold ' + u.text }, h(u.Ico, { className: 'h-3.5 w-3.5' }), x.signal)),
                h('td', { className: td }, '%' + x.confidence),
                h('td', { className: td }, usd(x.price)),
                h('td', { className: 'px-4 py-3.5 font-mono text-[12px] font-semibold tabular-nums ' + (x.change_pct >= 0 ? 'text-buy-neon' : 'text-sell') }, pct(x.change_pct)),
                h('td', { className: td }, x.sentiment_score != null ? Math.round(x.sentiment_score) + ' (' + x.sentiment_n + ')' : '—'),
                h('td', { className: td }, x.target_price != null ? usd(x.target_price) : '—'),
                h('td', { className: td }, x.stop_loss != null ? usd(x.stop_loss) : '—'),
                h('td', { className: td }, x.risk_reward != null ? '1:' + x.risk_reward : '—'),
                h('td', { className: 'px-4 py-3.5 font-mono text-[10px] text-muted' }, x.price_source || '—'));
            }))))),
      h('p', { className: 'm-0 mt-4 text-center text-[10px] leading-snug text-dim' }, 'Sinyaller duygu skoru (%65) ve 24 saatlik fiyat momentumunun (%35) bileşimidir; karar destek çıktısıdır, yatırım tavsiyesi değildir. Hisse verileri gecikmeli olabilir.'));
  }

  /* ---------- Sayfa: yalnızca canlı veri. Servis yoksa örnek veri GÖSTERİLMEZ; durum açıklanır ---------- */
  function SignalsEmpty({ ls }) {
    const reach = !!(ls && ls.source === 'api');
    return h('div', { className: 'fade-up' },
      h(PageHeader, { Ico: IZap, tone: 'border-buy/30 bg-buy/10 text-buy-neon', title: 'Canlı Sinyaller', sub: 'FinBERT duygu skoru + canlı fiyat', right: h(RefreshButton, { onClick: () => refreshAll({ force: true }), label: 'Yenile' }) }),
      h('div', { className: 'card px-5 py-12 text-center' },
        h('span', { className: 'mx-auto flex h-11 w-11 items-center justify-center rounded-xl border border-hold/30 bg-hold/10 text-hold' }, h(IAlert, { className: 'h-5 w-5' })),
        h('p', { className: 'm-0 mt-4 font-heading text-[16px] font-semibold text-white' }, reach ? 'Henüz sinyal üretilmedi' : 'Canlı sinyal servisi yanıt vermiyor'),
        h('p', { className: 'm-0 mx-auto mt-2 max-w-[520px] text-[13px] leading-relaxed text-muted' }, reach
          ? 'Sinyal motoru çalışıyor ama fiyat veya duygu verisi henüz yeterli değil. Birkaç saniye sonra otomatik güncellenir; "Yenile" ile hemen deneyebilirsin.'
          : 'Backend (FastAPI) kapalı ya da fiyat kaynağına ulaşılamıyor. Gerçek olmayan sinyal gösterilmez; servis döndüğünde bu sayfa otomatik canlıya geçer.')));
  }

  function SignalsPage({ market, lm, ls }) {
    const liveOk = !!(ls && ls.source === 'api' && Array.isArray(ls.items) && ls.items.length);
    if (!liveOk) return h(SignalsEmpty, { ls });
    const top = h('div', { className: 'mb-4 flex flex-wrap items-center gap-3' },
      h('span', { className: 'flex items-center gap-1.5 font-mono text-[10px] text-buy-neon' }, h('span', { className: 'h-1.5 w-1.5 rounded-full bg-buy-neon' }), 'Algoritmik sinyal motoru canlı · /api/signals/latest'));
    return h(LiveSignalsView, { ls, lm, top });
  }
