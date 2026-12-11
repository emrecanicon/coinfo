  /* ===== includes/notifications.php — Bildirimler: NotificationBell açılır penceresi + canlı bildirim üretimi ===== */

  const KIND_UI = {
    'AL': { Ico: ITrendUp, box: 'border-buy/40 bg-buy/10 text-buy-neon', tag: 'text-buy-neon' },
    'SAT': { Ico: ITrendDown, box: 'border-sell/40 bg-sell/10 text-sell', tag: 'text-sell' },
    'BEKLE': { Ico: IMinus, box: 'border-hold/40 bg-hold/10 text-hold', tag: 'text-hold' },
    'UYARI': { Ico: IAlert, box: 'border-hold/40 bg-hold/10 text-hold', tag: 'text-hold' },
    'FİYAT': { Ico: IDollar, box: 'border-info/40 bg-info/10 text-info', tag: 'text-info' },
    'RAPOR': { Ico: IFile, box: 'border-ai/40 bg-ai/10 text-ai', tag: 'text-ai' }
  };

  function seedNotifs() {
    const t = Date.now();
    return [
      ['n1', 'BTC', 'AL', 'Bitcoin için güçlü AL sinyali oluştu', 2, false],
      ['n2', 'NVDA', 'AL', "NVIDIA duygu skoru 82'ye yükseldi", 8, false],
      ['n3', 'SOL', 'SAT', "Solana için SAT sinyali — duygu 34'e düştü", 15, false],
      ['n4', 'BTC', 'UYARI', 'Bitcoin sosyal hacminde %94 artış tespit edildi', 32, true],
      ['n5', 'XRP', 'AL', 'XRP için AL sinyali — duygu 78', 60, true],
      ['n6', 'TSLA', 'BEKLE', "Tesla sinyali BEKLE'ye geçti", 120, true],
      ['n7', 'ETH', 'FİYAT', 'ETH fiyat alarmı: $3,800 seviyesi aşıldı', 180, true],
      ['n8', 'RAPOR', 'RAPOR', 'Haftalık performans özeti hazır', 1440, true]
    ].map(([id, sym, kind, text, m, read]) => ({ id, sym, kind, text, ts: t - m * 60000, read, dismissed: false }));
  }

  /* Ayarlara göre yeni bildirim üretimi (Faz 2: WebSocket /ws/alerts) */
function makeNotif(prefs, watch) {
    const pool = watch.length ? ASSETS.filter((a) => watch.includes(a.sym)) : ASSETS;
    const a = pool[Math.floor(Math.random() * pool.length)];
    const n = sigName(a.signal), opts = [];
    if (n === 'AL' && prefs.al) opts.push(['AL', a.name + ' için AL sinyali — duygu ' + a.score]);
    if (n === 'SAT' && prefs.sat) opts.push(['SAT', a.name + ' için SAT sinyali — duygu ' + a.score]);
    if (n === 'BEKLE' && prefs.bekle) opts.push(['BEKLE', a.name + " sinyali BEKLE'de, duygu " + a.score]);
    if (prefs.sentiment) opts.push(['UYARI', a.name + ' sosyal hacminde %' + Math.abs(a.volChg) + (a.volChg >= 0 ? ' artış' : ' düşüş') + ' tespit edildi']);
    if (prefs.price) opts.push(['FİYAT', a.sym + ' fiyat alarmı: ' + usd(a.price) + ' seviyesine yaklaştı']);
    if (!opts.length) return null;
    const o = opts[Math.floor(Math.random() * opts.length)];
    return { id: 'n' + Date.now(), sym: a.sym, kind: o[0], text: o[1], ts: Date.now(), read: false, dismissed: false };
  }

  /* ================= Bildirim zili ================= */
function NotificationBell({ notifs, setNotifs, onOpenAsset, onSeeAll }) {
    const [open, setOpen] = useState(false);
    const [now, setNow] = useState(Date.now());
    const boxRef = useRef(null);
    useEffect(() => {
      const md = (e) => { if (boxRef.current && !boxRef.current.contains(e.target)) setOpen(false); };
      const kd = (e) => { if (e.key === 'Escape') setOpen(false); };
      document.addEventListener('mousedown', md);
      document.addEventListener('keydown', kd);
      const t = setInterval(() => setNow(Date.now()), 20000);
      return () => { document.removeEventListener('mousedown', md); document.removeEventListener('keydown', kd); clearInterval(t); };
    }, []);
    const visible = notifs.filter((n) => !n.dismissed);
    const unread = visible.filter((n) => !n.read).length;
    const patch = (id, p) => setNotifs((l) => l.map((n) => (n.id === id ? { ...n, ...p } : n)));
    return h('div', { className: 'relative', ref: boxRef },
      h('button', { type: 'button', onClick: () => { setOpen(!open); setNow(Date.now()); }, 'aria-label': 'Bildirimler' + (unread ? ', ' + unread + ' yeni' : ''), 'aria-expanded': open, 'aria-haspopup': 'dialog',
        className: 'relative flex h-9 w-9 items-center justify-center rounded-lg border text-soft transition-colors hover:text-white ' + (open ? 'border-ink-strong bg-ink-active text-white' : 'border-ink-line hover:border-ink-strong') },
        h(IBell), unread > 0 && h('span', { className: 'absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-buy-neon' })),
      open && h('div', { role: 'dialog', 'aria-label': 'Bildirimler', className: 'fade-up absolute right-[-44px] top-11 z-50 w-[360px] max-w-[calc(100vw-24px)] overflow-hidden rounded-2xl border border-ink-strong bg-[#060e1c] shadow-[0_20px_60px_-12px_rgba(0,0,0,0.8)] sm:right-0' },
        h('div', { className: 'flex items-center justify-between gap-2 border-b border-ink-line px-4 py-3' },
          h('div', { className: 'flex items-center gap-2' },
            h(IBell, { className: 'h-4 w-4 text-link' }),
            h('span', { className: 'font-heading text-[14px] font-semibold text-white' }, 'Bildirimler'),
            unread > 0 && h('span', { className: 'rounded-full border border-buy/40 bg-buy/10 px-2 py-0.5 font-mono text-[10px] font-medium text-buy-neon' }, unread + ' yeni')),
          h('div', { className: 'flex items-center gap-3' },
            h('button', { type: 'button', disabled: unread === 0, onClick: () => setNotifs((l) => l.map((n) => ({ ...n, read: true }))),
              className: 'font-mono text-[10px] text-muted transition-colors hover:text-link disabled:cursor-default disabled:opacity-50 disabled:hover:text-muted' }, 'Tümünü okundu işaretle'),
            h('button', { type: 'button', disabled: visible.length === 0, onClick: () => setNotifs((l) => l.map((n) => ({ ...n, dismissed: true }))),
              className: 'font-mono text-[10px] text-muted transition-colors hover:text-sell disabled:cursor-default disabled:opacity-50 disabled:hover:text-muted' }, 'Temizle'))),
        visible.length === 0
          ? h('p', { className: 'm-0 px-4 py-10 text-center text-[13px] text-muted' }, 'Bildirim yok. Yeni sinyaller ve uyarılar burada görünür.')
          : h('ul', { className: 'm-0 max-h-[400px] list-none overflow-y-auto p-0' },
            visible.map((n, i) => {
              const k = KIND_UI[n.kind];
              return h('li', { key: n.id, className: 'flex items-stretch transition-colors hover:bg-white/[0.03] ' + (i ? 'border-t border-ink-line ' : '') + (n.read ? '' : 'bg-info/[0.05]') },
                h('button', { type: 'button', onClick: () => { patch(n.id, { read: true }); if (ASSETS.some((a) => a.sym === n.sym)) { setOpen(false); onOpenAsset(n.sym); } },
                  className: 'flex min-w-0 flex-1 items-start gap-3 py-3 pl-4 text-left' },
                  h('span', { className: 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border ' + k.box }, h(k.Ico, { className: 'h-4 w-4' })),
                  h('span', { className: 'min-w-0 flex-1' },
                    h('span', { className: 'flex items-center gap-1.5 font-mono text-[10px] font-medium' },
                      n.sym !== 'RAPOR' && h('span', { className: 'rounded border border-link/30 bg-link/10 px-1.5 py-0.5 text-link' }, n.sym),
                      h('span', { className: 'rounded border border-white/10 bg-white/[0.03] px-1.5 py-0.5 ' + k.tag }, n.kind)),
                    h('span', { className: 'mt-1.5 block text-[13px] leading-snug ' + (n.read ? 'text-soft' : 'font-medium text-white') }, n.text))),
                h('div', { className: 'flex w-[62px] shrink-0 flex-col items-end justify-between py-3 pr-3' },
                  h('span', { className: 'flex items-center gap-1.5 font-mono text-[10px] text-dim' }, ageText(n.ts, now),
                    h('button', { type: 'button', 'aria-label': 'Bildirimi kaldır', onClick: () => patch(n.id, { dismissed: true }), className: 'text-dim transition-colors hover:text-white' }, h(ICross, { className: 'h-3 w-3' }))),
                  !n.read && h('span', { className: 'h-1.5 w-1.5 rounded-full bg-link', 'aria-label': 'Okunmadı' })));
            })),
        h('button', { type: 'button', onClick: () => { setOpen(false); onSeeAll(); }, className: 'block w-full border-t border-ink-line px-4 py-3 text-center font-mono text-[11px] text-muted transition-colors hover:text-link' }, 'Tüm bildirimleri gör →')));
  }

