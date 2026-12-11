  /* ===== pages/admin.php — Yönetici Paneli: bot/AI KPI'ları, canlı FinBERT müdahale tablosu (human-in-the-loop), performans grafikleri, sistem konsolu, acil durdurma ===== */

  /* ================= Yönetici paneli: ek ikonlar ================= */
const IPower = mk(['M12 2v10', 'M18.4 6.6a9 9 0 1 1-12.77.04']);

  const ITerminal = mk(['m4 17 6-6-6-6', 'M12 19h8']);

  const IPlay = mk(['M6 3l14 9-14 9z']);

  const IUndo = mk(['M3 7v6h6', 'M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13']);

  const IEdit = mk(['M12 20h9', 'M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z']);

  const ICpu = (p) => h(Icon, { ...p, paths: ['M15 2v2', 'M15 20v2', 'M2 15h2', 'M2 9h2', 'M20 15h2', 'M20 9h2', 'M9 2v2', 'M9 20v2'] },
    h(React.Fragment, null, h('rect', { key: 'a', x: 4, y: 4, width: 16, height: 16, rx: 2 }), h('rect', { key: 'b', x: 8, y: 8, width: 8, height: 8, rx: 1 })));

  /* ================= Sabitler + sahte veri ================= */
  const ADM_C = { gpu: '#8B9CF7', ram: '#2DD4BF', cpu: '#FBBF24', rt: '#0EA5E9', x: '#60A5FA', reddit: '#FBBF24' };

  const ADM_SVC = { FASTAPI: '#0EA5E9', SCRAPER: '#F472B6', FINBERT: '#A78BFA', CELERY: '#2DD4BF' };

  const ADM_LVL = { INFO: 'text-soft', WARN: 'text-hold', ERROR: 'text-sell', CRITICAL: 'font-bold text-sell' };

  const ADM_TXT = { 'POZİTİF': 'Pozitif', 'NEGATİF': 'Negatif', 'NÖTR': 'Nötr' };

  const ADM_LABELS = ['POZİTİF', 'NEGATİF', 'NÖTR'];

  // Etiketin hangi motordan geldiği: FinBERT (gerçek model) / SÖZLÜK (yedek analizör) / MOCK (API kapalı)
  const ADM_ENGINE = {
    finbert: { t: 'FinBERT', cls: 'border-ai/40 bg-ai/10 text-[#A5B4FC]', tip: 'Etiket canlı FinBERT API çıkarımıdır' },
    lexicon: { t: 'SÖZLÜK', cls: 'border-hold/40 bg-hold/10 text-hold', tip: 'Yedek anahtar kelime analizörü (yapay zeka değil)' },
    mock: { t: 'MOCK', cls: 'border-ink-line text-dim', tip: 'Sahte veri: API kapalı' }
  };

  function admPad(n) { return String(n).padStart(2, '0'); }

  function admClock(ts) { const d = new Date(ts); return admPad(d.getHours()) + ':' + admPad(d.getMinutes()) + ':' + admPad(d.getSeconds()); }

  /* Konsol: sahte sistem günlüğü ÜRETİLMEZ. Yalnızca gerçek backend (SOCIAL SCRAPER) satırları ve bağlantı durumu yazılır. */
  function admSeedLogs() {
    return [{ id: 1, t: Date.now(), svc: 'FASTAPI', lvl: 'INFO', msg: 'Yönetici paneli açıldı — backend durumu kontrol ediliyor…' }];
  }

  function admSeries(seed, n, base, amp, lo, hi) {
    const r = rng(seed), out = [];
    let v = base;
    for (let i = 0; i < n; i++) { v += (base - v) * 0.2 + (r() - 0.5) * amp; out.push(Math.max(lo, Math.min(hi, v))); }
    return out;
  }

  function admInitMetrics() {
    const r = rng('adm-days');
    const days = [];
    for (let i = 0; i < 13; i++) days.push({ x: Math.round(150 + r() * 55), r: Math.round(52 + r() * 28) });
    return {
      rt: admSeries('adm-rt', 40, 41, 14, 18, 95), gpu: admSeries('adm-gpu', 40, 68, 12, 30, 96),
      ram: admSeries('adm-ram', 40, 61, 4, 45, 85), cpu: admSeries('adm-cpu', 40, 44, 14, 15, 90),
      twH: admSeries('adm-tw', 24, 142, 40, 70, 210), rdH: admSeries('adm-rd', 24, 38, 12, 15, 70),
      queue: 1284, workers: 8, up: 12258, days, today: { x: 96.4, r: 31.2 }
    };
  }

  function admTick(m, run, liveRt) {
    const w = (v, t, a, lo, hi) => Math.max(lo, Math.min(hi, v + (t - v) * 0.3 + (Math.random() - 0.5) * a));
    const last = (a) => a[a.length - 1];
    const nx = (a, v) => a.slice(1).concat(v);
    const tw = run ? w(last(m.twH), 142, 40, 60, 220) : 0, rd = run ? w(last(m.rdH), 38, 12, 12, 75) : 0;
    return {
      ...m,
      rt: nx(m.rt, run ? (liveRt != null ? liveRt : w(last(m.rt), 42, 16, 18, 110)) : 0),
      gpu: nx(m.gpu, w(last(m.gpu), run ? 68 : 6, run ? 12 : 2, 2, 97)),
      ram: nx(m.ram, w(last(m.ram), run ? 62 : 38, 3, 30, 88)),
      cpu: nx(m.cpu, w(last(m.cpu), run ? 44 : 7, run ? 14 : 2, 3, 92)),
      twH: nx(m.twH, tw), rdH: nx(m.rdH, rd),
      queue: run ? Math.round(w(m.queue, 1280, 180, 600, 2200)) : Math.floor(m.queue * 0.55),
      today: run ? { x: m.today.x + 0.2 + Math.random() * 0.35, r: m.today.r + 0.05 + Math.random() * 0.15 } : m.today,
      up: run ? m.up + 1.5 : m.up
    };
  }

  const admUptime = (s) => admPad(Math.floor(s / 3600)) + ':' + admPad(Math.floor((s % 3600) / 60)) + ':' + admPad(Math.floor(s % 60));

  /* ================= Küçük bileşenler ================= */
  function AdmPill({ on, onText, offText }) {
    return h('span', { className: 'inline-flex shrink-0 items-center gap-1.5 rounded-md border px-2 py-0.5 font-mono text-[10px] font-medium ' + (on ? 'border-buy/40 bg-buy/10 text-buy-neon' : 'border-sell/40 bg-sell/10 text-sell') },
      h('span', { className: 'h-1.5 w-1.5 rounded-full ' + (on ? 'pulse-dot bg-buy-neon' : 'bg-sell') }), on ? onText : offText);
  }

  function AdmSpark({ data, color }) {
    const W = 96, H = 28, mx = Math.max.apply(null, data) || 1, mn = Math.min.apply(null, data);
    const pts = data.map((v, i) => (i / (data.length - 1) * W).toFixed(1) + ',' + (H - 2 - ((v - mn) / ((mx - mn) || 1)) * (H - 4)).toFixed(1)).join(' ');
    return h('svg', { viewBox: '0 0 ' + W + ' ' + H, className: 'h-7 w-24 shrink-0', 'aria-hidden': true },
      h('polyline', { points: pts, fill: 'none', stroke: color, strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round' }));
  }

  function AdmStat({ icon, label, on, onText, offText, value, unit, sub, spark, color, bar }) {
    const tone = on ? color : '#EF4444';
    return h('div', { className: 'card lift flex flex-col px-4 py-4' },
      h('div', { className: 'flex items-center justify-between gap-2' },
        h('p', { className: 'm-0 flex items-center gap-2 font-mono text-[10px] uppercase tracking-[0.18em] text-muted' }, icon, label),
        h(AdmPill, { on, onText, offText })),
      h('div', { className: 'mt-3 flex items-end justify-between gap-3' },
        h('p', { className: 'm-0 font-heading text-[30px] font-semibold tabular-nums leading-none', style: { color: tone } }, value, unit && h('span', { className: 'ml-1.5 font-mono text-[11px] font-normal text-muted' }, unit)),
        spark && h(AdmSpark, { data: spark, color: tone })),
      bar != null && h('div', { className: 'mt-3 h-1.5 overflow-hidden rounded-full bg-ink-line' }, h('div', { className: 'h-full rounded-full', style: { width: bar + '%', background: tone } })),
      h('p', { className: 'm-0 mt-3 font-mono text-[10px] leading-snug text-dim' }, sub));
  }

  /* Çizgi grafik kartı: imleçle üzerine gelince değer okuması (crosshair) */
  function AdmChartCard({ Ico, title, series, min, max, ticks, unit, fmt, note }) {
    const [hi, setHi] = useState(null);
    const W = 400, H = 150, N = series[0].data.length;
    const x = (i) => (i / (N - 1)) * W, y = (v) => H - ((v - min) / (max - min)) * H;
    const path = (d) => d.map((v, i) => (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(v).toFixed(1)).join(' ');
    const at = hi == null ? N - 1 : hi;
    function mv(e) {
      const r = e.currentTarget.getBoundingClientRect();
      setHi(Math.max(0, Math.min(N - 1, Math.round(((e.clientX - r.left) / r.width) * (N - 1)))));
    }
    const gid = 'adm-g-' + title.replace(/\W/g, '');
    return h('div', { className: 'card lift flex flex-col' },
      h(CardTitle, { Ico, right: hi == null ? 'canlı' : '−' + Math.round((N - 1 - hi) * 1.5) + ' sn' }, title),
      h('div', { className: 'flex flex-wrap items-center gap-x-4 gap-y-1 px-4 pt-3' },
        series.map((s) => h('span', { key: s.name, className: 'flex items-center gap-1.5 font-mono text-[11px] text-slate-200' },
          h('span', { className: 'inline-block h-0 w-4 border-t-2', style: { borderColor: s.color, borderTopStyle: s.dash ? 'dashed' : 'solid' } }),
          s.name, h('span', { className: 'font-semibold tabular-nums text-white' }, fmt(s.data[at]) + unit)))),
      h('div', { className: 'px-4 pb-4 pt-3' },
        h('div', { className: 'relative' },
          h('div', { className: 'pointer-events-none absolute inset-y-0 left-0 flex w-9 flex-col justify-between text-right font-mono text-[9px] leading-none text-dim' },
            ticks.slice().reverse().map((t) => h('span', { key: t }, t + unit))),
          h('svg', { viewBox: '0 0 ' + W + ' ' + H, preserveAspectRatio: 'none', className: 'ml-10 block h-[150px] w-[calc(100%-2.5rem)] overflow-visible', onMouseMove: mv, onMouseLeave: () => setHi(null), role: 'img', 'aria-label': title },
            h('defs', null, h('linearGradient', { id: gid, x1: 0, y1: 0, x2: 0, y2: 1 }, h('stop', { offset: '0%', stopColor: series[0].color, stopOpacity: 0.22 }), h('stop', { offset: '100%', stopColor: series[0].color, stopOpacity: 0 }))),
            ticks.map((t) => h('line', { key: t, x1: 0, x2: W, y1: y(t), y2: y(t), stroke: '#14274a', strokeWidth: 1, vectorEffect: 'non-scaling-stroke' })),
            series.length === 1 && h('path', { d: path(series[0].data) + ' L' + W + ' ' + H + ' L0 ' + H + ' Z', fill: 'url(#' + gid + ')' }),
            series.map((s) => h('path', { key: s.name, d: path(s.data), fill: 'none', stroke: s.color, strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round', strokeDasharray: s.dash ? '5 4' : undefined, vectorEffect: 'non-scaling-stroke' })),
            hi != null && h('line', { x1: x(hi), x2: x(hi), y1: 0, y2: H, stroke: '#8296b8', strokeWidth: 1, strokeDasharray: '3 3', vectorEffect: 'non-scaling-stroke' }),
            h('rect', { x: 0, y: 0, width: W, height: H, fill: 'transparent' }))),
        h('div', { className: 'ml-10 mt-1.5 flex justify-between font-mono text-[9px] text-dim' }, h('span', null, '−60 sn'), h('span', null, note || 'şimdi'))));
  }

  /* Günlük işlenen veri hacmi: X + Reddit yığılmış sütunlar (bin gönderi) */
  function AdmVolumeCard({ days, today }) {
    const [hi, setHi] = useState(null);
    const all = days.concat([{ x: today.x, r: today.r }]);
    const mx = 300;
    const now = new Date();
    const lab = (i) => { const d = new Date(now.getTime() - (all.length - 1 - i) * 86400000); return i === all.length - 1 ? 'Bugün' : d.getDate() + '/' + (d.getMonth() + 1); };
    const at = hi == null ? all.length - 1 : hi;
    const sel = all[at];
    return h('div', { className: 'card lift flex flex-col' },
      h(CardTitle, { Ico: IBars, right: 'son 14 gün · örnek' }, 'Günlük işlenen veri'),
      h('div', { className: 'flex flex-wrap items-center gap-x-4 gap-y-1 px-4 pt-3' },
        h('span', { className: 'font-mono text-[11px] text-slate-200' }, lab(at), ' ', h('span', { className: 'font-semibold tabular-nums text-white' }, (sel.x + sel.r).toFixed(1) + 'K gönderi')),
        [['X', ADM_C.x, sel.x], ['Reddit', ADM_C.reddit, sel.r]].map(([n, c, v]) => h('span', { key: n, className: 'flex items-center gap-1.5 font-mono text-[11px] text-slate-200' },
          h('span', { className: 'inline-block h-2.5 w-2.5 rounded-sm', style: { background: c } }), n, h('span', { className: 'tabular-nums text-white' }, v.toFixed(1) + 'K')))),
      h('div', { className: 'px-4 pb-4 pt-3' },
        h('div', { className: 'relative' },
          h('div', { className: 'pointer-events-none absolute inset-y-0 left-0 flex w-9 flex-col justify-between text-right font-mono text-[9px] leading-none text-dim' },
            [300, 200, 100, 0].map((t) => h('span', { key: t }, t + 'K'))),
          h('div', { className: 'ml-10 flex h-[150px] items-end gap-1 border-b border-ink-line', onMouseLeave: () => setHi(null) },
            all.map((d, i) => {
              const tot = d.x + d.r;
              return h('div', { key: i, onMouseEnter: () => setHi(i), className: 'flex h-full flex-1 flex-col justify-end ' + (i === at ? 'opacity-100' : 'opacity-80') },
                h('div', { className: 'flex w-full flex-col gap-[2px]', style: { height: (tot / mx) * 100 + '%' } },
                  h('div', { className: 'w-full rounded-t-[4px]', style: { flex: d.r, background: ADM_C.reddit } }),
                  h('div', { className: 'w-full', style: { flex: d.x, background: ADM_C.x } })));
            }))),
        h('div', { className: 'ml-10 mt-1.5 flex gap-1 font-mono text-[8px] text-dim' },
          all.map((d, i) => h('span', { key: i, className: 'flex-1 whitespace-nowrap text-center ' + (i === at ? 'text-soft' : '') }, i % 2 === (all.length - 1) % 2 ? lab(i) : '')))));
  }

  /* ================= Canlı sistem konsolu ================= */
  function AdmTerminal({ logs, filter, setFilter, running, onClear }) {
    const ref = useRef(null);
    const stick = useRef(true);
    const rows = logs.filter((l) => filter === 'Tümü' || l.svc === filter.toUpperCase());
    useEffect(() => {
      const el = ref.current;
      if (el && stick.current) el.scrollTop = el.scrollHeight;
    }, [rows.length, filter]);
    function onScroll(e) {
      const el = e.currentTarget;
      stick.current = el.scrollHeight - el.scrollTop - el.clientHeight < 40;
    }
    return h('div', { className: 'overflow-hidden rounded-2xl border border-ink-line bg-[#01040b]' },
      h('div', { className: 'flex flex-wrap items-center gap-3 border-b border-ink-line bg-ink-panel px-4 py-2.5' },
        h('span', { className: 'flex items-center gap-1.5', 'aria-hidden': true }, ['#EF4444', '#F59E0B', '#10B981'].map((c) => h('span', { key: c, className: 'h-2.5 w-2.5 rounded-full', style: { background: c, opacity: 0.85 } }))),
        h('p', { className: 'm-0 flex items-center gap-2 font-mono text-[11px] text-soft' }, h(ITerminal, { className: 'h-3.5 w-3.5 text-link' }), 'coinfo@localhost: backend — [SOCIAL SCRAPER] canlı günlük'),
        h('div', { className: 'ml-auto flex flex-wrap items-center gap-2' },
          h(Seg, { label: 'Servis filtresi', options: ['Tümü', 'FastAPI', 'Scraper', 'FinBERT'], value: filter, onChange: setFilter }),
          h('button', { type: 'button', onClick: onClear, className: 'h-7 rounded-md border border-ink-line px-3 font-mono text-[11px] text-muted transition-colors hover:border-ink-strong hover:text-soft' }, 'Temizle'),
          h('span', { className: 'flex items-center gap-1.5 font-mono text-[10px] ' + (running ? 'text-buy-neon' : 'text-sell') }, h('span', { className: 'h-1.5 w-1.5 rounded-full ' + (running ? 'pulse-dot bg-buy-neon' : 'bg-sell') }), running ? 'CANLI' : 'DURDURULDU'))),
      h('div', { ref, onScroll, role: 'log', 'aria-live': 'off', 'aria-label': 'Sistem günlükleri', className: 'h-[340px] overflow-y-auto px-4 py-3 font-mono text-[11.5px] leading-[1.7]' },
        rows.map((l) => h('div', { key: l.id, className: 'whitespace-pre-wrap break-all' },
          h('span', { className: 'text-dim' }, admClock(l.t) + ' '),
          h('span', { className: 'font-semibold', style: { color: ADM_SVC[l.svc] } }, l.svc.padEnd(8) + ' '),
          h('span', { className: ADM_LVL[l.lvl] }, l.lvl.padEnd(9)),
          h('span', { className: l.lvl === 'CRITICAL' ? 'text-sell' : 'text-slate-300' }, l.msg))),
        h('div', null, h('span', { className: 'text-buy-neon' }, 'coinfo@server:~$ '), h('span', { className: 'pulse-dot inline-block h-3.5 w-1.5 translate-y-0.5 bg-buy-neon' }))));
  }

  /* ================= YÖNETİCİ PANELİ ================= */
  function AdminPanel({ api }) {
    const [running, setRunning] = useState(true);
    const [confirm, setConfirm] = useState(false);
    const [m, setM] = useState(admInitMetrics);
    const social = useLiveSocial();                 // backend'in topladığı GERÇEK gönderiler (Reddit / X) + toplayıcı durumu
    const liveOn = social.source === 'api';
    const [ov, setOv] = useState({});                // manuel etiket düzeltmeleri: { [postId]: 'POZİTİF' ... }
    const [logs, setLogs] = useState(admSeedLogs);
    const [fixed, setFixed] = useState(0);
    const [filter, setFilter] = useState('Tümü');
    const [srcF, setSrcF] = useState('Tümü');
    const [logFilter, setLogFilter] = useState('Tümü');
    const [editId, setEditId] = useState(null);
    const runRef = useRef(true);
    const seq = useRef(5000);
    const seenLog = useRef(0);
    const apiRef = useRef(api);
    const liveRt = useRef(null);      // son canlı model gecikmesi (ms): "Model yanıt süresi" grafiğine akar
    const prevMode = useRef(api.mode);
    runRef.current = running;
    apiRef.current = api;

    function pushLogs(list) {
      setLogs((l) => l.concat(list.map((e) => ({ id: ++seq.current, t: Date.now(), svc: e[0], lvl: e[1], msg: e[2] }))).slice(-150));
    }

    useEffect(() => {
      const id = setInterval(() => setM((p) => admTick(p, runRef.current, apiRef.current.online ? liveRt.current : null)), 1500);
      return () => clearInterval(id);
    }, []);
    // Gerçek toplayıcı günlükleri (backend "[SOCIAL SCRAPER] ..." satırları) konsola akar; sahte günlük üretilmez.
    useEffect(() => {
      const st = social.status;
      if (!st || !st.logs) return;
      const fresh = st.logs.filter((l) => l.ts > seenLog.current);
      if (!fresh.length) return;
      seenLog.current = fresh[fresh.length - 1].ts;
      setLogs((l) => l.concat(fresh.map((e) => ({ id: ++seq.current, t: e.ts, svc: /FinBERT analizi başarısız/.test(e.msg) ? 'FINBERT' : 'SCRAPER', lvl: e.level === 'WARNING' ? 'WARN' : e.level === 'ERROR' ? 'ERROR' : 'INFO', msg: e.msg.replace('[SOCIAL SCRAPER] ', '') }))).slice(-150));
    }, [social.status]);
    // Gerçek FinBERT gecikmesi (ms) → "Model yanıt süresi" grafiği
    useEffect(() => {
      const it = social.items.find((p) => p.latency_ms != null);
      if (it) liveRt.current = it.latency_ms;
    }, [social.items]);
    // API bağlantı durumu değişince konsola yaz
    useEffect(() => {
      const was = prevMode.current;
      if (was === api.mode) return;
      prevMode.current = api.mode;
      if (api.mode === 'mock') pushLogs([['FASTAPI', 'WARN', 'Backend erişilemiyor — MOCK veri moduna geçildi (otomatik yeniden denenecek)']]);
      else if (was === 'mock') pushLogs([['FASTAPI', 'INFO', 'Backend yeniden bağlandı — canlı FinBERT moduna dönüldü']]);
    }, [api.mode]);
    useEffect(() => {
      if (!confirm) return undefined;
      const id = setTimeout(() => setConfirm(false), 7000);
      return () => clearTimeout(id);
    }, [confirm]);

    function stopAll() {
      setRunning(false); setConfirm(false);
      Api.postJson('/social/control', { action: 'pause' });      // gerçek toplayıcıyı durdur (backend kapalıysa sessizce atlanır)
      pushLogs([['FASTAPI', 'CRITICAL', 'ACİL DURDURMA tetiklendi (kullanıcı: admin) — Reddit/X toplayıcısı duraklatıldı']]);
    }
    function startAll() {
      setRunning(true);
      Api.postJson('/social/control', { action: 'resume' });
      pushLogs([['FASTAPI', 'INFO', 'Veri akışı yeniden başlatıldı (kullanıcı: admin)']]);
      LiveSocial.refresh(true);
    }
    function relabel(p, label) {
      setEditId(null);
      if (label === p.label) return;
      setOv((o) => ({ ...o, [p.id]: label }));
      if (!p.manual) setFixed((n) => n + 1);
      pushLogs([['FINBERT', 'INFO', 'human-in-the-loop: ' + p.id + ' ' + p.label.toLowerCase() + ' → ' + label.toLowerCase() + ' (admin) · yalnızca bu oturumda geçerli']]);
    }
    function undo(p) {
      setOv((o) => { const n = { ...o }; delete n[p.id]; return n; });
      setFixed((n) => Math.max(0, n - 1));
      pushLogs([['FINBERT', 'INFO', 'human-in-the-loop: ' + p.id + ' düzeltmesi geri alındı']]);
    }

    const posts = useMemo(() => (liveOn ? social.items.map((p) => ({
      id: p.id, t: p.created_at, src: postSource(p) === 'twitter' ? 'x' : postSource(p) === 'news' ? 'news' : 'reddit', via: twVia(p), user: postSource(p) === 'twitter' ? (p.user || p.author || 'X') : p.author + ' · ' + p.user,
      text: p.text, url: p.url, syms: p.symbols, orig: p.label_tr, label: ov[p.id] || p.label_tr, manual: !!ov[p.id],
      conf: p.confidence, lang: p.language, engine: p.engine === 'lexicon' ? 'lexicon' : 'finbert'
    })) : []), [liveOn, social.items, ov]);
    const sc = social.status, tw = sc && sc.sources.twitter, rd = sc && sc.sources.reddit, nw = sc && sc.sources.news;
    // Twitter/X durumu: doğrudan aktarım (Nitter/Syndication/RSSHub) kapalı olsa da GNEWS-X yedeği tweet getiriyorsa kart "Aktif" gösterilir
    const twPosts = (Array.isArray(social.items) ? social.items : []).filter((p) => postSource(p) === 'twitter');
    const twCount = twPosts.length;
    const twTransport = (tw && tw.transport) || (twPosts.length && twVia(twPosts[0]) === 'GNEWS-X' ? 'gnews-x' : '');
    const twBackup = twTransport === 'gnews-x' || (twCount > 0 && twPosts.every((p) => twVia(p) === 'GNEWS-X'));
    const twActive = !!(tw && (tw.ok || twCount > 0));
    const twOnText = twBackup ? 'Aktif (GNEWS-X Yedeği)' : twTransport === 'syndication' ? 'Çalışıyor (Syndication)' : twTransport === 'rsshub' ? 'Çalışıyor (RSSHub)' : /^nitter/.test(twTransport) ? 'Çalışıyor (Nitter)' : twCount > 0 && !(tw && tw.ok) ? 'Aktif (hafızadaki tweetler)' : 'Çalışıyor';
    const padSpark = (x) => { const hh = x && x.history && x.history.length > 1 ? x.history : [0, 0]; return hh; };
    const fbShare = posts.length ? Math.round((posts.filter((p) => p.engine === 'finbert').length / posts.length) * 100) : 0;
    const last = (a) => a[a.length - 1];
    const rows = posts.filter((p) => (filter === 'Tümü' || (filter === 'Düşük güven' ? p.conf < 0.7 && !p.manual : p.manual)) && (srcF === 'Tümü' || p.src === (srcF === 'Twitter / X' ? 'x' : SRC_KEY[srcF])));
    const rtMax = Math.max(120, Math.ceil(Math.max.apply(null, m.rt) / 60) * 60);   // canlı gecikme 120 ms'yi aşarsa eksen büyür
    const low = posts.filter((p) => p.conf < 0.7 && !p.manual).length;
    const th = 'px-4 py-3 text-left font-mono text-[10px] font-normal uppercase tracking-[0.18em] text-muted';
    const smallBtn = 'h-7 rounded-md border px-2.5 font-mono text-[10px] transition-colors ';

    return h('div', { className: 'fade-up' },
      h(PageHeader, { Ico: IShield, tone: 'border-ai/40 bg-ai/10 text-[#A5B4FC]', title: 'Yönetici Paneli', sub: 'Sistem durumu · FinBERT müdahale · canlı konsol' }),

      /* 5) Acil durdurma */
      h('div', { className: 'card mb-5 flex flex-wrap items-center gap-4 px-5 py-4 ' + (running ? 'border-sell/25' : 'border-sell/60'), style: running ? undefined : { background: 'rgba(239,68,68,0.08)' } },
        h('span', { className: 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border ' + (running ? 'border-sell/40 bg-sell/10 text-sell' : 'border-sell bg-sell/20 text-sell') }, h(IPower, { className: 'h-5 w-5' })),
        h('div', { className: 'min-w-0' },
          h('p', { className: 'm-0 font-mono text-[10px] uppercase tracking-[0.18em] text-muted' }, 'Acil Durdurma · Veri Akışı'),
          h('p', { className: 'm-0 mt-1 font-heading text-[18px] font-semibold ' + (running ? 'text-white' : 'text-sell') }, running ? 'AKTİF — tüm servisler çalışıyor' : 'DURDURULDU — acil durdurma devrede'),
          h('p', { className: 'm-0 mt-0.5 font-mono text-[10px] text-dim' }, running ? (api.online ? 'Reddit/X toplayıcısı ve FinBERT çıkarımı açık · her ' + (sc ? sc.interval_s : 60) + ' sn taranır' : 'Backend kapalı — toplayıcı çalışmıyor') : 'Reddit/X toplayıcısı duraklatıldı · yeni gönderi çekilmiyor')),
        h('div', { className: 'ml-auto flex flex-wrap items-center gap-2.5' },
          running && confirm && h('span', { className: 'fade-up text-[12px] text-soft' }, 'Tüm veri akışı durdurulacak. Emin misin?'),
          running && !confirm && h('button', { type: 'button', onClick: () => setConfirm(true), className: 'flex h-11 items-center gap-2 rounded-lg border border-sell bg-sell px-5 font-heading text-[13px] font-semibold tracking-wide text-white shadow-[0_0_24px_-6px_rgba(239,68,68,0.7)] transition-colors hover:bg-red-600' }, h(IPower, { className: 'h-4 w-4' }), 'ACİL DURDUR'),
          running && confirm && h('button', { type: 'button', onClick: stopAll, className: 'flex h-11 items-center gap-2 rounded-lg border border-sell bg-sell px-5 font-heading text-[13px] font-semibold tracking-wide text-white shadow-[0_0_24px_-6px_rgba(239,68,68,0.7)] transition-colors hover:bg-red-600' }, h(IPower, { className: 'h-4 w-4' }), 'Evet, durdur'),
          running && confirm && h('button', { type: 'button', onClick: () => setConfirm(false), className: 'h-11 rounded-lg border border-ink-line px-4 text-[13px] text-soft transition-colors hover:border-ink-strong hover:text-white' }, 'Vazgeç'),
          !running && h('button', { type: 'button', onClick: startAll, className: 'btn-primary flex h-11 items-center gap-2 rounded-lg px-5 font-heading text-[13px] font-semibold text-ink-deep transition-opacity hover:opacity-90' }, h(IPlay, { className: 'h-4 w-4' }), 'SİSTEMİ BAŞLAT'))),

      /* 1) KPI kartları — Twitter/X ve Reddit kartları backend toplayıcısından (gerçek), diğerleri örnek/simüle */
      h('div', { className: 'grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4' },
        h(AdmStat, { icon: h(XIcon), label: 'Twitter / X', on: running && twActive, onText: twOnText, offText: !api.online ? 'API kapalı' : !running ? 'Durduruldu' : tw && tw.enabled ? 'Erişilemiyor' : 'Kapalı',
          value: tw ? tw.rate_per_min.toFixed(1) : '0', unit: 'tweet/dk', color: '#0EA5E9', spark: padSpark(tw),
          sub: !tw ? 'Backend kapalı · veri yok' : twActive
            ? twCount + ' tweet akışta' + (tw.ok ? ' · son tur ' + tw.last_count + ' yeni' : ' · son tur yeni tweet yok') + ' · toplam ' + tw.total + (twBackup ? ' · Nitter/Syndication kapalı, Google News yedeği' : twTransport ? ' · ' + twTransport.toUpperCase() : '')
            : 'Twitter/X aktarımları kapalı' + (nw && nw.ok ? ' → haber RSS devrede (toplam ' + nw.total + ' haber)' : ' — X için ücretsiz resmî API yok') }),
        h(AdmStat, { icon: h(RedditIcon), label: 'Reddit (.json)', on: running && !!(rd && rd.ok), onText: 'Çalışıyor', offText: !api.online ? 'API kapalı' : !running ? 'Durduruldu' : 'Erişilemiyor',
          value: rd ? rd.rate_per_min.toFixed(1) : '0', unit: 'gönderi/dk', color: '#F59E0B', spark: padSpark(rd),
          sub: !rd ? 'Backend kapalı · veri yok' : rd.ok ? 'Son tur: ' + rd.last_count + ' yeni · toplam ' + rd.total + ' · ' + rd.subreddits.length + ' subreddit · ' + String(rd.transport || '').toUpperCase() : (rd.last_error || 'Henüz denenmedi').slice(0, 120) }),
        h(AdmStat, { icon: h(ICpu, { className: 'h-3.5 w-3.5 text-soft' }), label: 'FinBERT AI Modülü', on: running && api.online, onText: api.mode === 'fallback' ? 'Yedek analiz' : 'Canlı API', offText: running ? 'API kapalı' : 'Boşta', value: fbShare + '%', color: '#A78BFA', bar: fbShare,
          sub: (api.online && api.models[0] ? api.models[0].name + ' · ' + (api.models[0].device || '—') + (api.models[0].loaded ? '' : ' · yüklü değil') : 'API kapalı') + ' · ' + posts.length + ' gönderi, FinBERT payı · ' + fixed + ' düzeltme' }),
        h(AdmStat, { icon: h(IList, { className: 'h-3.5 w-3.5 text-soft' }), label: 'Toplama Döngüsü', on: running && api.online, onText: 'Aktif', offText: running ? 'API kapalı' : 'Duraklatıldı', value: sc ? trNum(sc.cycles) : '0', unit: 'tur', color: '#10B981',
          sub: sc ? 'Her ' + sc.interval_s + ' sn · bellekte ' + trNum(sc.stored) + ' gönderi · haber ' + (nw ? nw.total : 0) + ' · son tur ' + (sc.last_run_at ? admClock(sc.last_run_at) : '—') : 'Backend kapalı' })),

      /* 2) Canlı FinBERT analiz & müdahale tablosu */
      h('div', { className: 'card mt-5 overflow-hidden' },
        h(CardTitle, { Ico: IMsg, right: rows.length + ' kayıt · ' + fixed + ' düzeltme' }, 'Canlı FinBERT analizi · İnsan müdahalesi'),
        h('div', { className: 'flex flex-wrap items-center gap-3 border-b border-ink-line px-4 py-3' },
          h('span', { className: 'flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-[0.18em] text-muted' }, h(IFilter, { className: 'h-3.5 w-3.5' }), 'Filtre'),
          h(Seg, { label: 'Tablo filtresi', options: ['Tümü', 'Düşük güven', 'Manuel'], value: filter, onChange: setFilter }),
          h(Seg, { label: 'Kaynak filtresi', options: SRC_FILTERS, value: srcF, onChange: setSrcF }),
          low > 0 && h('span', { className: 'flex items-center gap-1.5 font-mono text-[10px] text-hold' }, h(IAlert, { className: 'h-3.5 w-3.5' }), low + ' paylaşım düşük güvenli — inceleme önerilir'),
          h('span', { className: 'ml-auto flex items-center gap-3' },
            h('span', { className: 'flex items-center gap-1.5 font-mono text-[10px] ' + (!running ? 'text-sell' : api.online ? 'text-buy-neon' : 'text-hold') }, h('span', { className: 'h-1.5 w-1.5 rounded-full ' + (!running ? 'bg-sell' : api.online ? 'pulse-dot bg-buy-neon' : 'bg-hold') }),
              !running ? 'Akış durduruldu' : !api.online ? 'API kapalı · gönderi yok' : api.mode === 'fallback' ? 'Gerçek gönderiler · yedek analizör' : 'Gerçek gönderiler · FinBERT canlı'),
            h(RefreshButton, { onClick: () => refreshAll({ force: true, market: false }), label: 'Şimdi tara', title: 'Reddit/X\'i hemen tara, FinBERT ile analiz et ve tabloyu yenile' }))),
        h('div', { className: 'max-h-[460px] overflow-auto' },
          h('table', { className: 'w-full min-w-[980px] border-collapse' },
            h('thead', null, h('tr', { className: 'sticky top-0 z-10 border-b border-ink-line bg-[#060e1c]' }, ['Zaman', 'Kaynak', 'Paylaşım', 'FinBERT etiketi', 'Güven skoru', 'Manuel müdahale'].map((c) => h('th', { key: c, scope: 'col', className: th }, c)))),
            h('tbody', null,
              rows.length === 0
                ? h('tr', null, h('td', { colSpan: 6, className: 'px-4 py-10 text-center text-[13px] leading-relaxed text-muted' },
                    !api.online ? 'Backend (FastAPI) kapalı: gerçek gönderi çekilemiyor. Sahte gönderi gösterilmez — sunucuyu başlatınca akış kendiliğinden gelir.'
                      : !liveOn || social.items.length === 0 ? 'Toplayıcı çalışıyor ama henüz gönderi alınamadı' + (rd && rd.last_error ? ' (Reddit: ' + rd.last_error.slice(0, 80) + ')' : '') + '. "Şimdi tara" ile deneyebilirsin.'
                        : 'Bu filtreyle eşleşen paylaşım yok.'))
                : rows.map((p, i) => {
                    const pc = Math.round(p.conf * 100), lowc = p.conf < 0.7 && !p.manual, editing = editId === p.id;
                    return h('tr', { key: p.id, className: 'transition-colors hover:bg-white/[0.02] ' + (i ? 'border-t border-ink-line ' : '') + (p.manual ? 'bg-ai/[0.05]' : '') },
                      h('td', { className: 'whitespace-nowrap px-4 py-3 font-mono text-[11px] text-[#3b6aa0]' }, admClock(p.t)),
                      h('td', { className: 'px-4 py-3' },
                        h('span', { className: 'flex items-center gap-2' }, p.src === 'x' ? h(XIcon) : p.src === 'news' ? h(INews, { className: 'h-4 w-4 text-link' }) : h(RedditIcon), h('span', { className: 'whitespace-nowrap font-mono text-[11px] text-soft' }, p.user), p.src === 'x' && p.via && h('span', { className: 'rounded border border-link/30 bg-link/10 px-1 py-px font-mono text-[9px] text-link' }, p.via))),
                      h('td', { className: 'max-w-[460px] px-4 py-3 text-[12.5px] leading-snug text-slate-200' },
                        h(PostBody, { id: p.id, text: p.text, lang: p.lang, textClass: 'm-0', rowClass: 'mt-1.5 flex flex-wrap items-center gap-1.5' },
                          p.syms.map((y) => h('span', { key: y, className: 'rounded border border-link/30 bg-link/10 px-1.5 py-0.5 font-mono text-[9px] text-link' }, '$' + y)),
                          p.url && h('a', { href: p.url, target: '_blank', rel: 'noopener noreferrer', className: 'inline-flex items-center gap-1 font-mono text-[9px] text-muted hover:text-link' }, h(IExternal, { className: 'h-3 w-3' }), 'kaynak'))),
                      h('td', { className: 'px-4 py-3' },
                        h('span', { className: 'flex flex-wrap items-center gap-1.5' },
                          h('span', { className: 'inline-flex items-center rounded-md border px-2.5 py-1 font-mono text-[10px] font-medium ' + LABEL[p.label] }, ADM_TXT[p.label]),
                          p.manual && h('span', { className: 'inline-flex items-center gap-1 rounded-md border border-ai/40 bg-ai/10 px-2 py-0.5 font-mono text-[9px] text-[#A5B4FC]' }, h(IUser, { className: 'h-3 w-3' }), 'İNSAN'),
                          !p.manual && h('span', { title: ADM_ENGINE[p.engine].tip, className: 'inline-flex items-center rounded-md border px-1.5 py-0.5 font-mono text-[9px] ' + ADM_ENGINE[p.engine].cls }, ADM_ENGINE[p.engine].t))),
                      h('td', { className: 'px-4 py-3' },
                        p.manual
                          ? h('span', { className: 'font-mono text-[11px] text-[#A5B4FC]' }, 'Manuel onay')
                          : h('span', { className: 'flex items-center gap-2' },
                              h('span', { className: 'h-1.5 w-14 overflow-hidden rounded-full bg-ink-line' }, h('span', { className: 'block h-full rounded-full', style: { width: pc + '%', background: lowc ? '#F59E0B' : '#10B981' } })),
                              h('span', { className: 'font-mono text-[11px] tabular-nums ' + (lowc ? 'text-hold' : 'text-slate-200') }, pc + '%'),
                              lowc && h(IAlert, { className: 'h-3.5 w-3.5 text-hold' }))),
                      h('td', { className: 'px-4 py-3' },
                        editing
                          ? h('span', { className: 'fade-up flex flex-wrap items-center gap-1.5' },
                              ADM_LABELS.map((lb) => h('button', { key: lb, type: 'button', onClick: () => relabel(p, lb), disabled: lb === p.label, className: smallBtn + (lb === p.label ? 'cursor-not-allowed border-ink-line text-dim opacity-50' : LABEL[lb] + ' hover:brightness-125') }, ADM_TXT[lb])),
                              h('button', { type: 'button', onClick: () => setEditId(null), 'aria-label': 'Vazgeç', className: smallBtn + 'border-ink-line text-muted hover:text-white' }, h(ICross, { className: 'h-3 w-3' })))
                          : h('span', { className: 'flex items-center gap-1.5' },
                              h('button', { type: 'button', onClick: () => setEditId(p.id), className: smallBtn + 'inline-flex items-center gap-1.5 border-ink-line text-soft hover:border-info/50 hover:text-link' }, h(IEdit, { className: 'h-3 w-3' }), 'Etiketi Değiştir'),
                              p.manual && h('button', { type: 'button', onClick: () => undo(p), title: 'Düzeltmeyi geri al', className: smallBtn + 'inline-flex items-center gap-1 border-transparent text-muted hover:text-soft' }, h(IUndo, { className: 'h-3 w-3' }), 'Geri al'))));
                  }))))),

      /* 3) Performans grafikleri */
      h('div', { className: 'mt-5 grid grid-cols-1 gap-4 lg:grid-cols-3' },
        h(AdmChartCard, { Ico: IActivity, title: 'Model yanıt süresi' + (liveRt.current != null && api.online ? '' : ' · örnek'), series: [{ name: 'FinBERT', data: m.rt, color: ADM_C.rt }], min: 0, max: rtMax, ticks: [0, rtMax / 3, (rtMax * 2) / 3, rtMax], unit: ' ms', fmt: (v) => Math.round(v) }),
        h(AdmChartCard, { Ico: ICpu, title: 'GPU / RAM · örnek', series: [{ name: 'GPU', data: m.gpu, color: ADM_C.gpu }, { name: 'RAM', data: m.ram, color: ADM_C.ram }, { name: 'CPU', data: m.cpu, color: ADM_C.cpu, dash: true }], min: 0, max: 100, ticks: [0, 50, 100], unit: '%', fmt: (v) => Math.round(v) }),
        h(AdmVolumeCard, { days: m.days, today: m.today })),

      /* 4) Canlı sistem konsolu */
      h('div', { className: 'mt-5' },
        h(AdmTerminal, { logs, filter: logFilter, setFilter: setLogFilter, running, onClear: () => setLogs([]) })),
      h('p', { className: 'm-0 mt-4 text-center text-[10px] leading-snug text-dim' }, 'Gönderi tablosu, Twitter/X · Reddit kartları ve konsol gerçek backend toplayıcısından gelir. GPU/RAM, günlük hacim ve (canlı analiz yoksa) yanıt süresi grafikleri örnek/simülasyondur; Celery/Redis henüz kurulu değil.'));
  }

  /* Yetki kapısı: yönlendirme index.php'de yapılır; bu, doğrudan render edilmeye karşı ikinci savunma hattıdır. */
  function AdminPage({ role, api }) {
    if (role !== 'admin') {
      return h('div', { className: 'card mx-auto mt-10 max-w-[480px] px-6 py-8 text-center' },
        h('span', { className: 'mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-sell/40 bg-sell/10 text-sell' }, h(IShield, { className: 'h-6 w-6' })),
        h('p', { className: 'm-0 mt-4 font-heading text-[18px] font-semibold text-white' }, 'Erişim engellendi'),
        h('p', { className: 'm-0 mt-1.5 text-[13px] text-muted' }, 'Yönetici Paneli yalnızca admin rolündeki kullanıcılar içindir.'));
    }
    return h(AdminPanel, { api });
  }
