  /* ===== includes/navbar.php — Üst gezinme barı (Navbar), global arama (Ctrl K) ve canlı fiyat akış bandı (TickerStrip) ===== */

  /* ================= Üst bar ================= */
const NAV = [['dashboard', 'Dashboard', IGrid], ['markets', 'Piyasalar', IGlobe], ['index', 'Endeks', IActivity], ['signals', 'Sinyaller', IZap], ['about', 'Hakkımızda', IInfo], ['settings', 'Ayarlar', ISettings], ['admin', 'Admin', IShield]];

  /* Role-Based Access: 'admin' sekmesi yalnızca yönetici rolüne gösterilir (menü + Ctrl K araması) */
const navFor = (role) => NAV.filter((n) => n[0] !== 'admin' || role === 'admin');

  /* Genel arama: varlıklar + sayfalar, Ctrl/⌘ + K ile açılır, ok tuşlarıyla gezilir */
function GlobalSearch({ market, onOpenAsset, onNav, autoFocus, onClose, role }) {
    const [q, setQ] = useState('');
    const [open, setOpen] = useState(false);
    const [idx, setIdx] = useState(0);
    const inputRef = useRef(null);
    const boxRef = useRef(null);
    const term = q.trim().toLowerCase();
    const assets = (term
      ? ASSETS.filter((a) => a.sym.toLowerCase().includes(term) || a.name.toLowerCase().includes(term))
      : ASSETS.slice().sort((a, b) => b.msgs - a.msgs)).slice(0, 6);
    const pages = navFor(role).filter((n) => !term || n[1].toLowerCase().includes(term));
    const items = assets.map((a) => ({ type: 'asset', a })).concat(pages.map((n) => ({ type: 'page', id: n[0], label: n[1], Ico: n[2] })));
    useEffect(() => {
      const kd = (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key && e.key.toLowerCase() === 'k') { e.preventDefault(); if (inputRef.current) { inputRef.current.focus(); setOpen(true); } }
      };
      const md = (e) => { if (boxRef.current && !boxRef.current.contains(e.target)) setOpen(false); };
      document.addEventListener('keydown', kd);
      document.addEventListener('mousedown', md);
      if (autoFocus && inputRef.current) { inputRef.current.focus(); setOpen(true); }
      return () => { document.removeEventListener('keydown', kd); document.removeEventListener('mousedown', md); };
    }, []);
    useEffect(() => { setIdx(0); }, [q]);
    function choose(it) {
      if (it.type === 'asset') onOpenAsset(it.a.sym); else onNav(it.id);
      setQ(''); setOpen(false);
      if (inputRef.current) inputRef.current.blur();
      if (onClose) onClose();
    }
    function onKey(e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); setOpen(true); setIdx((i) => Math.min(i + 1, items.length - 1)); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setIdx((i) => Math.max(i - 1, 0)); }
      else if (e.key === 'Enter' && items[idx]) { e.preventDefault(); choose(items[idx]); }
      else if (e.key === 'Escape') { setOpen(false); if (inputRef.current) inputRef.current.blur(); if (onClose) onClose(); }
    }
    const label = (t) => h('p', { className: 'm-0 px-3 pb-1 pt-2 font-mono text-[9px] uppercase tracking-[0.2em] text-dim' }, t);
    return h('div', { ref: boxRef, className: 'relative w-full' },
      h('label', { htmlFor: 'global-search', className: 'sr-only' }, 'Varlık veya sayfa ara'),
      h('span', { className: 'pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted' }, h(ISearch, { className: 'h-4 w-4' })),
      h('input', { id: 'global-search', ref: inputRef, type: 'text', value: q, autoComplete: 'off', role: 'combobox', 'aria-expanded': open, 'aria-controls': 'global-search-list',
        placeholder: 'Varlık veya sayfa ara…', onChange: (e) => { setQ(e.target.value); setOpen(true); }, onFocus: () => setOpen(true), onKeyDown: onKey,
        className: 'h-10 w-full rounded-lg border border-ink-line bg-ink-field pl-9 pr-16 text-[13px] text-white outline-none transition-colors placeholder:text-muted hover:border-ink-strong focus:border-info focus:ring-1 focus:ring-info/40' }),
      h('kbd', { className: 'pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 rounded border border-ink-line bg-ink-deep px-1.5 py-0.5 font-mono text-[10px] text-muted lg:block' }, 'Ctrl K'),
      open && h('div', { id: 'global-search-list', role: 'listbox', className: 'fade-up absolute left-0 right-0 top-12 z-50 max-h-[70vh] overflow-y-auto rounded-xl border border-ink-strong bg-[#060e1c] p-1.5 shadow-[0_20px_60px_-12px_rgba(0,0,0,0.8)]' },
        items.length === 0 ? h('p', { className: 'm-0 px-3 py-6 text-center text-[13px] text-muted' }, 'Sonuç bulunamadı.') : null,
        assets.length > 0 && label(term ? 'Varlıklar' : 'Popüler varlıklar'),
        assets.map((a, i) => {
          const m = market.find((x) => x.sym === a.sym), up = m.chg >= 0;
          return h('button', { key: a.sym, type: 'button', role: 'option', 'aria-selected': idx === i, onMouseEnter: () => setIdx(i), onClick: () => choose(items[i]),
            className: 'flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left transition-colors ' + (idx === i ? 'bg-white/[0.06]' : '') },
            h(SymBadge, { a, small: true }),
            h('span', { className: 'min-w-0 flex-1' }, h('span', { className: 'block font-heading text-[13px] font-semibold text-white' }, a.sym), h('span', { className: 'block truncate font-mono text-[10px] text-dim' }, a.name)),
            h('span', { className: 'text-right font-mono text-[11px] tabular-nums' }, h('span', { className: 'block text-slate-200' }, usd(m.price)), h('span', { className: up ? 'text-buy-neon' : 'text-sell' }, pct(m.chg))),
            h(SigPill, { name: sigName(a.signal) }));
        }),
        pages.length > 0 && label('Sayfalar'),
        pages.map((p, j) => {
          const i = assets.length + j;
          return h('button', { key: p[0], type: 'button', role: 'option', 'aria-selected': idx === i, onMouseEnter: () => setIdx(i), onClick: () => choose(items[i]),
            className: 'flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left transition-colors ' + (idx === i ? 'bg-white/[0.06]' : '') },
            h('span', { className: 'flex h-6 w-6 items-center justify-center rounded-md border border-ink-line text-soft' }, h(p[2], { className: 'h-3.5 w-3.5' })),
            h('span', { className: 'flex-1 text-[13px] text-slate-200' }, p[1]),
            h('span', { className: 'font-mono text-[10px] text-dim' }, 'Sayfa'));
        })));
  }

  /* Backend (FastAPI) bağlantı rozeti: canlı / yedek analizör / mock */
function ApiPill({ api }) {
    const M = {
      live: ['border-ai/40 bg-ai/10 text-[#A5B4FC]', 'bg-[#A5B4FC] pulse-dot', 'FINBERT API', 'FastAPI bağlı, FinBERT canlı'],
      fallback: ['border-hold/40 bg-hold/10 text-hold', 'bg-hold pulse-dot', 'YEDEK ANALİZ', 'FastAPI bağlı ama FinBERT yüklü değil: yedek analizör'],
      mock: ['border-ink-line bg-white/[0.03] text-muted', 'bg-muted', 'MOCK VERİ', 'FastAPI sunucusuna ulaşılamıyor: sahte veri modu (otomatik yeniden denenir)'],
      checking: ['border-ink-line text-dim', 'bg-dim', 'API…', 'Backend kontrol ediliyor']
    };
    const [cls, dot, text, tip] = M[api.mode] || M.checking;
    return h('span', { title: tip, className: 'hidden items-center gap-1.5 rounded-md border px-2.5 py-1.5 font-mono text-[10px] font-medium lg:flex ' + cls },
      h('span', { className: 'h-1.5 w-1.5 rounded-full ' + dot }), text);
  }

  /* ================= Üst bar (web portalı) ================= */
function Navbar({ page, onNav, bell, market, profile, onOpenAsset, role, api }) {
    const [sOpen, setSOpen] = useState(false);
    return h(React.Fragment, null,
      h('div', { className: 'page-w flex h-[60px] items-center gap-3 lg:gap-5' },
        h('a', { href: '#dashboard', onClick: (e) => { e.preventDefault(); onNav('dashboard'); }, className: 'flex shrink-0 items-center gap-2.5', 'aria-label': 'COINFO ana sayfa' },
          h('img', { src: LOGO, alt: '', className: 'h-[34px] w-auto select-none', draggable: false }),
          h('span', { className: 'hidden font-heading text-[18px] font-bold tracking-wide text-white sm:inline' }, 'COINFO')),
        h('nav', { 'aria-label': 'Ana menü', className: 'no-scrollbar flex shrink-0 items-center gap-1 overflow-x-auto' },
          navFor(role).map(([id, label, Ico]) => {
            const active = page === id;
            return h('a', { key: id, href: '#' + id, onClick: (e) => { e.preventDefault(); onNav(id); }, 'aria-current': active ? 'page' : undefined, title: label,
              className: 'flex h-10 shrink-0 items-center gap-2 rounded-lg border px-3 text-[13px] font-medium transition-colors ' + (active ? 'border-ink-strong bg-ink-active text-white' : 'border-transparent text-muted hover:bg-white/[0.03] hover:text-soft') },
              h(Ico, { className: 'h-4 w-4' }), h('span', { className: active ? '' : 'hidden xl:inline' }, label));
          })),
        h('div', { className: 'hidden min-w-0 flex-1 justify-center lg:flex' },
          h('div', { className: 'w-full max-w-[480px]' }, h(GlobalSearch, { market, onOpenAsset, onNav, role }))),
        h('div', { className: 'ml-auto flex shrink-0 items-center gap-2.5 lg:ml-0' },
          h('button', { type: 'button', onClick: () => setSOpen(!sOpen), 'aria-label': 'Ara', 'aria-expanded': sOpen, className: 'flex h-10 w-10 items-center justify-center rounded-lg border border-ink-line text-soft transition-colors hover:border-ink-strong hover:text-white lg:hidden' }, h(ISearch)),
          h('span', { className: 'hidden items-center gap-1.5 rounded-md border border-buy/40 bg-buy/10 px-2.5 py-1.5 font-mono text-[10px] font-medium text-buy-neon md:flex' },
            h('span', { className: 'pulse-dot h-1.5 w-1.5 rounded-full bg-buy-neon' }), 'CANLI'),
          h(ApiPill, { api }),
          h(NotificationBell, bell),
          h('button', { type: 'button', onClick: () => onNav('settings'), 'aria-label': 'Profil ve ayarlar', title: 'Profil ve ayarlar', className: 'flex h-10 items-center gap-2.5 rounded-lg border border-transparent pl-1 pr-1 transition-colors hover:border-ink-line hover:bg-white/[0.03] xl:pr-3' },
            h('span', { className: 'flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-link to-info font-heading text-[12px] font-bold text-white' }, initialsOf(profile.name)),
            h('span', { className: 'hidden text-left xl:block' },
              h('span', { className: 'block text-[12px] font-semibold leading-tight text-white' }, profile.name),
              role === 'admin' ? h('span', { className: 'block font-mono text-[10px] leading-tight text-[#A5B4FC]' }, 'Yönetici') : h('span', { className: 'block font-mono text-[10px] leading-tight text-buy-neon' }, 'Pro Plan'))))),
      sOpen && h('div', { className: 'page-w fade-up border-t border-ink-line py-2.5 lg:hidden' }, h(GlobalSearch, { market, onOpenAsset, onNav, role, autoFocus: true, onClose: () => setSOpen(false) })));
  }

  /* ================= Ticker bandı ================= */
function TickerStrip({ market, lm }) {
    // Canlı mod: /api/market/ticker'dan gelen gerçek fiyatlar; aksi halde mock market. Duygu skoru her iki durumda market'ten.
    const isLive = !!(lm && lm.source === 'api' && lm.ticker && lm.ticker.length);
    const scoreBy = {};
    market.forEach((m) => { scoreBy[m.sym] = m.score; });
    const allStale = isLive && lm.ticker.every((t) => t.stale);
    const items = isLive ? lm.ticker.map((t) => ({ sym: t.sym, price: t.price, chg: t.chg, stale: t.stale, score: scoreBy[t.sym] })) : market;
    const row = (suffix) => items.map((x) => {
      const up = x.chg >= 0;
      return h('div', { key: x.sym + suffix, className: 'flex shrink-0 items-center gap-2 px-6 font-mono text-[11px] tabular-nums wide:text-[12px]' },
        h('span', { className: 'font-semibold text-white' }, x.sym),
        h('span', { className: x.stale ? 'text-muted' : 'text-soft', title: x.stale ? 'Fiyat güncellenemedi, son bilinen değer' : undefined }, usd(x.price)),
        h('span', { className: 'flex items-center gap-0.5 ' + (up ? 'text-buy-neon' : 'text-sell') }, up ? h(IUp, { className: 'h-3 w-3' }) : h(IDown, { className: 'h-3 w-3' }), pct(x.chg)),
        x.score != null && h('span', { className: 'text-muted', title: 'FinBERT duygu skoru' }, '· duygu ' + x.score));
    });
    return h('div', { className: 'flex items-stretch border-b border-ink-line bg-ink', 'aria-label': 'Canlı fiyat ve duygu bandı' },
      h('div', { className: 'z-10 flex shrink-0 items-center gap-1.5 border-r border-ink-line bg-ink px-3 font-mono text-[9px] uppercase tracking-[0.16em] ' + (isLive ? 'text-buy-neon' : 'text-muted'), title: isLive ? 'Fiyatlar canlı: ' + priceSourceInfo(lm).text : 'Canlı fiyat servisi yok — örnek (mock) veri gösteriliyor' },
        h('span', { className: 'h-1.5 w-1.5 rounded-full ' + (isLive ? 'bg-buy-neon' : 'bg-[#475569]') }), isLive ? (allStale ? 'Son bilinen' : 'Canlı') : 'Mock'),
      h('div', { className: 'marquee-wrap min-w-0 flex-1 overflow-hidden' },
        h('div', { className: 'marquee h-[34px] items-center' }, row('a'), h('div', { className: 'flex', 'aria-hidden': true }, row('b')))));
  }

