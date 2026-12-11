  /* ===== includes/components.php — Ortak arayüz bileşenleri: SigPill, SymBadge, PageHeader, Seg, Kpi, CardTitle, Toggle ===== */

  function Toggle({ on, onChange, label }) {
    return h('button', { type: 'button', role: 'switch', 'aria-checked': on, 'aria-label': label, onClick: () => onChange(!on),
      className: 'relative h-6 w-10 shrink-0 rounded-full transition-colors ' + (on ? 'bg-buy-neon' : 'bg-[#1c2a4a]') },
      h('span', { className: 'absolute top-0.5 h-5 w-5 rounded-full bg-[#e6ebff] shadow transition-all ' + (on ? 'left-[18px]' : 'left-0.5') }));
  }

  const SIG_UI = {
    AL: { text: 'text-buy-neon', box: 'border-buy/40 bg-buy/10', bar: '#00E676', Ico: ITrendUp },
    BEKLE: { text: 'text-hold', box: 'border-hold/40 bg-hold/10', bar: '#F59E0B', Ico: IMinus },
    SAT: { text: 'text-sell', box: 'border-sell/40 bg-sell/10', bar: '#F97316', Ico: ITrendDown }
  };

  function SigPill({ name }) {
    const u = SIG_UI[name];
    return h('span', { className: 'inline-flex shrink-0 items-center gap-1 rounded-md border px-2 py-0.5 font-mono text-[10px] font-medium ' + u.box + ' ' + u.text }, h(u.Ico, { className: 'h-3 w-3' }), name);
  }

  function SymBadge({ a, small }) {
    const u = SIG_UI[sigName(a.signal)];
    return h('span', { className: 'flex shrink-0 items-center justify-center rounded-lg border font-mono font-semibold ' + u.box + ' ' + u.text + (small ? ' h-6 w-6 text-[9px]' : ' h-9 w-9 text-[11px]') }, a.sym.slice(0, 2));
  }

  function PageHeader({ Ico, tone, title, sub, right }) {
    return h('div', { className: 'mb-5 flex flex-wrap items-center gap-3' },
      h('span', { className: 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border ' + tone }, h(Ico, { className: 'h-5 w-5' })),
      h('div', null,
        h('h1', { className: 'm-0 font-heading text-[22px] font-semibold leading-tight text-white' }, title),
        h('p', { className: 'm-0 mt-0.5 font-mono text-[10px] uppercase tracking-[0.18em] text-muted' }, sub)),
      right && h('div', { className: 'ml-auto flex items-center gap-2' }, right));
  }

  function Seg({ label, options, value, onChange }) {
    return h('div', { role: 'group', 'aria-label': label, className: 'flex flex-wrap gap-0.5 rounded-lg border border-ink-line bg-ink-deep p-0.5' },
      options.map((o) => h('button', { key: o, type: 'button', 'aria-pressed': o === value, onClick: () => onChange(o),
        className: 'h-7 rounded-md border px-3 font-mono text-[11px] transition-colors ' + (o === value ? 'border-info/50 bg-info/15 text-link' : 'border-transparent text-muted hover:text-soft') }, o)));
  }

  function Kpi({ label, value, sub, color, cls }) {
    return h('div', { className: 'card lift px-4 py-4 ' + (cls || '') },
      h('p', { className: 'm-0 font-mono text-[10px] uppercase tracking-[0.18em] text-muted' }, label),
      h('p', { className: 'm-0 mt-2 font-heading text-[30px] font-semibold tabular-nums leading-none', style: { color } }, value),
      sub && h('p', { className: 'm-0 mt-2 font-mono text-[10px] text-dim' }, sub));
  }

  function CardTitle({ Ico, children, right }) {
    return h('div', { className: 'flex items-center justify-between gap-3 border-b border-ink-line px-4 py-3' },
      h('p', { className: 'm-0 flex items-center gap-2 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, Ico && h(Ico, { className: 'h-3.5 w-3.5 text-link' }), children),
      right && h('span', { className: 'font-mono text-[10px] text-dim' }, right));
  }


  /* Yenile butonu: tıklanınca onClick() (Promise döndürür) çalışır, bitene kadar ikon döner ve buton kilitlenir */
  function RefreshButton({ onClick, label = 'Yenile', title, className = '' }) {
    const [busy, setBusy] = useState(false);
    const alive = useRef(true);
    useEffect(() => () => { alive.current = false; }, []);
    async function run() {
      if (busy) return;
      setBusy(true);
      const t0 = Date.now();
      try { await onClick(); } catch (e) { /* hata kullanıcıya yansımaz, canlı veri yoksa mock sürer */ }
      setTimeout(() => { if (alive.current) setBusy(false); }, Math.max(0, 500 - (Date.now() - t0)));   // ikon en az 0.5 sn dönsün
    }
    return h('button', { type: 'button', onClick: run, disabled: busy, title: title || 'Canlı verileri API\'den yeniden çek', 'aria-label': label + (busy ? ' (yükleniyor)' : ''),
      className: 'inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg border border-ink-line px-2.5 font-mono text-[11px] text-soft transition-colors hover:border-ink-strong hover:text-white disabled:cursor-wait disabled:opacity-70 ' + className },
      h(IRefresh, { className: 'h-3.5 w-3.5 ' + (busy ? 'animate-spin' : '') }), label);
  }

  /* Arama kutusu (anında filtreleme) */
  function SearchBox({ value, onChange, placeholder, label = 'Ara' }) {
    return h('div', { className: 'relative' },
      h(ISearch, { className: 'pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted' }),
      h('input', { type: 'search', value, 'aria-label': label, placeholder: placeholder || 'Sembol veya isim ara…', onChange: (e) => onChange(e.target.value),
        className: 'h-8 w-[210px] rounded-lg border border-ink-line bg-ink-deep pl-8 pr-2.5 font-mono text-[11px] text-white outline-none placeholder:text-muted focus:border-info focus:ring-1 focus:ring-info/40' }));
  }

  /* Varlık filtreleri (Sinyaller + Piyasalar ortak): arama + tür + duygu */
  const matchAsset = (sym, name, q) => { const t = q.trim().toLowerCase(); return !t || sym.toLowerCase().includes(t) || String(name || '').toLowerCase().includes(t); };

  const matchSent = (score, f) => f === 'Tümü' || (f === 'Pozitif' ? score >= 60 : score < 40);
