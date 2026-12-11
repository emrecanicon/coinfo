  /* ===== pages/giris.php — Giriş / Kayıt Ol ekranı (#giris) — doğrulama yok, butona basınca doğrudan #dashboard ===== */

  /* ================= Giriş / Kayıt ekranı (#giris) ================= */
const AuthScreen = (function () {
  /* ---------- İkonlar (lucide yolları, satır içi) ---------- */
  function Icon({ paths, className = 'h-4 w-4', sw = 2, children }) {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: sw, strokeLinecap: 'round', strokeLinejoin: 'round', className, 'aria-hidden': true },
      (paths || []).map((d, i) => h('path', { key: i, d })), children);
  }
  const ArrowRight = (p) => h(Icon, { ...p, paths: ['M5 12h14', 'M12 5l7 7-7 7'] });
  const Eye = (p) => h(Icon, { ...p, paths: ['M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0'] }, h('circle', { cx: 12, cy: 12, r: 3 }));
  const EyeOff = (p) => h(Icon, { ...p, paths: ['M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49', 'M14.084 14.158a3 3 0 0 1-4.242-4.242', 'M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143', 'm2 2 20 20'] });
  const Cpu = (p) => h(Icon, { ...p, sw: 1.75, paths: ['M15 2v2', 'M15 20v2', 'M2 15h2', 'M2 9h2', 'M20 15h2', 'M20 9h2', 'M9 2v2', 'M9 20v2'] },
    h('rect', { x: 4, y: 4, width: 16, height: 16, rx: 2 }), h('rect', { x: 9, y: 9, width: 6, height: 6, rx: 1 }));
  const Trend = (p) => h(Icon, { ...p, sw: 1.75, paths: ['M16 7h6v6', 'm22 7-8.5 8.5-5-5L2 17'] });
  const Zap = (p) => h(Icon, { ...p, sw: 1.75, paths: ['M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z'] });
  const XIcon = () => h('svg', { viewBox: '0 0 24 24', fill: 'currentColor', className: 'h-[18px] w-[18px]', 'aria-hidden': true },
    h('path', { d: 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z' }));
  const RedditIcon = () => h('svg', { viewBox: '0 0 24 24', fill: 'currentColor', className: 'h-[18px] w-[18px]', 'aria-hidden': true },
    h('path', { d: 'M12 0C5.373 0 0 5.373 0 12c0 6.628 5.373 12 12 12s12-5.372 12-12c0-6.627-5.373-12-12-12zm6.066 13.71c.147.307.22.64.22.99 0 2.54-2.96 4.6-6.61 4.6s-6.61-2.06-6.61-4.6c0-.35.073-.683.22-.99a1.5 1.5 0 1 1 1.68-2.4c1.04-.7 2.43-1.15 3.99-1.2l.8-3.8a.34.34 0 0 1 .4-.26l2.6.55a1.1 1.1 0 1 1-.12.57l-2.3-.49-.7 3.3c1.52.07 2.88.52 3.9 1.2a1.5 1.5 0 1 1 1.53 2.53zM9 12.5a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2zm5.9 3.1c-.07-.07-.74.6-2.9.6s-2.83-.67-2.9-.6a.3.3 0 0 0 0 .42c.5.5 1.5.86 2.9.86s2.4-.36 2.9-.86a.3.3 0 0 0 0-.42zM15 12.5a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2z' }));

  /* ---------- Canlı fiyat bandı ---------- */
  function useTicker() {
    const [items, setItems] = useState([
      { s: 'BTC', c: 4.2 }, { s: 'ETH', c: 2.8 }, { s: 'TSLA', c: -0.6 }, { s: 'NVDA', c: 7.1 }
    ]);
    useEffect(() => {
      const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (reduce) return undefined;
      const id = setInterval(() => {
        setItems((prev) => prev.map((it) => ({ ...it, c: Math.round((it.c + (Math.random() - 0.5) * 0.4) * 10) / 10 })));
      }, 2500);
      return () => clearInterval(id);
    }, []);
    return items;
  }

  function TickerBadges() {
    const items = useTicker();
    return h('ul', { 'aria-label': 'Canlı piyasa fiyat bandı', className: 'm-0 flex list-none flex-wrap justify-center gap-2 p-0' },
      items.map((it) => {
        const up = it.c >= 0;
        return h('li', { key: it.s, className: 'flex items-center gap-1.5 rounded-md border px-2.5 py-1 font-mono text-[11px] tabular-nums transition-colors ' + (up ? 'border-buy/30 bg-buy/10' : 'border-sell/30 bg-sell/10') },
          h('span', { className: 'font-medium text-slate-200' }, it.s),
          h('span', { className: up ? 'text-buy-neon' : 'text-sell' }, (up ? '+' : '') + it.c.toFixed(1) + '%'));
      }));
  }

  /* ---------- Sol marka paneli ---------- */
  const FEATURES = [
    { Ico: Cpu, title: 'Gerçek Zamanlı NLP Analizi', desc: 'Twitter & Reddit · Türkçe/İngilizce' },
    { Ico: Trend, title: 'Duygu Skoru & Trend İzleme', desc: 'Korku/Açgözlülük endeksi' },
    { Ico: Zap, title: 'Algoritmik AL / SAT Sinyalleri', desc: 'Zamanlama tahmin motoru' }
  ];

  function BrandPanel() {
    return h('aside', { className: 'relative flex flex-col items-center justify-center overflow-hidden bg-ink-deep px-6 pb-24 pt-10 md:min-h-screen md:px-8 md:py-12 md:pb-16' },
      h('div', { 'aria-hidden': true, className: 'brand-glow pointer-events-none absolute left-1/2 top-[26%] h-[420px] w-[420px] max-w-full -translate-x-1/2 -translate-y-1/2 rounded-full' }),
      h('div', { className: 'relative flex w-full max-w-[260px] flex-col items-center' },
        h('img', { src: LOGO, alt: 'COINFO', width: 185, height: 170, draggable: false, className: 'h-[130px] w-auto select-none md:h-[150px]' }),
        h('p', { className: 'mt-6 text-center font-mono text-[10px] uppercase leading-relaxed tracking-[0.3em] text-dim md:mt-8' }, 'Şeffaf Veri · Anlık Analiz · Doğru Bilgi'),
        h('span', { className: 'mt-6 h-px w-12 bg-gradient-to-r from-transparent via-link to-transparent md:mt-7' }),
        h('div', { className: 'mt-7 w-full space-y-2.5 md:mt-8' },
          FEATURES.map((f) =>
            h('div', { key: f.title, className: 'flex items-center gap-3 rounded-xl border border-ink-line/60 bg-white/[0.02] px-3.5 py-3' },
              h('span', { className: 'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-link/25 bg-link/10 text-link' }, h(f.Ico)),
              h('div', { className: 'min-w-0' },
                h('p', { className: 'm-0 text-[13px] font-semibold text-slate-200' }, f.title),
                h('p', { className: 'm-0 font-mono text-[10px] text-dim' }, f.desc)))))),
      h('div', { className: 'relative mt-7' }, h(TickerBadges)),
      h('svg', { 'aria-hidden': true, viewBox: '0 0 588 120', preserveAspectRatio: 'none', className: 'pointer-events-none absolute inset-x-0 bottom-0 h-[110px] w-full' },
        h('defs', null, h('linearGradient', { id: 'bgfill', x1: 0, y1: 0, x2: 0, y2: 1 },
          h('stop', { offset: '0%', stopColor: '#10B981', stopOpacity: 0.14 }), h('stop', { offset: '100%', stopColor: '#10B981', stopOpacity: 0 }))),
        h('path', { d: 'M0 100 L60 96 L110 86 L170 90 L230 66 L290 72 L350 50 L410 58 L470 30 L530 24 L588 12 L588 120 L0 120 Z', fill: 'url(#bgfill)' }),
        h('path', { d: 'M0 100 L60 96 L110 86 L170 90 L230 66 L290 72 L350 50 L410 58 L470 30 L530 24 L588 12', fill: 'none', stroke: '#10B981', strokeOpacity: 0.35, strokeWidth: 1.5, vectorEffect: 'non-scaling-stroke' })),
      h('p', { className: 'absolute bottom-4 left-0 right-0 m-0 px-4 text-center font-mono text-[10px] text-dim/70' }, '© 2026 COINFO · Yatırım tavsiyesi değildir'));
  }

  /* ---------- Form parçaları ---------- */
  function Field({ id, label, type, password, ...rest }) {
    const [show, setShow] = useState(false);
    const t = password ? (show ? 'text' : 'password') : type || 'text';
    return h('div', null,
      h('label', { htmlFor: id, className: 'mb-2 block text-[11px] font-medium uppercase tracking-[0.08em] text-muted' }, label),
      h('div', { className: 'relative' },
        h('input', { id, type: t, className: 'h-[46px] w-full rounded-[10px] border bg-ink-field px-4 text-[14px] text-white outline-none transition-colors placeholder:text-soft/60 focus:border-info focus:ring-1 focus:ring-info/40 ' + 'border-ink-line ' + (password ? 'pr-11' : ''), ...rest }),
        password && h('button', { type: 'button', onClick: () => setShow(!show), 'aria-label': show ? 'Şifreyi gizle' : 'Şifreyi göster', className: 'absolute right-3 top-1/2 -translate-y-1/2 text-muted transition-colors hover:text-link' }, show ? h(EyeOff) : h(Eye))));
  }

  function AuthForm({ mode, onLogin }) {
    const reg = mode === 'register';
    const [v, setV] = useState({ name: '', email: '', password: '', confirm: '' });
    const set = (k) => (e) => setV({ ...v, [k]: e.target.value });

    // Demo: doğrulama yok. Alanlar boş olsa bile butona basılır basılmaz oturum açılır (#dashboard).
    function submit(e) {
      e.preventDefault();
      onLogin({ name: reg ? v.name.trim() : '', email: v.email.trim(), register: reg });
    }

    return h('form', { onSubmit: submit, noValidate: true, className: 'space-y-4' },
      reg && h(Field, { id: 'reg-name', label: 'Ad Soyad', autoComplete: 'name', placeholder: 'Adınızı girin', value: v.name, onChange: set('name') }),
      h(Field, { id: mode + '-email', label: 'E-posta', type: 'email', autoComplete: 'email', placeholder: 'ornek@email.com', value: v.email, onChange: set('email') }),
      h(Field, { id: mode + '-password', label: 'Şifre', password: true, autoComplete: reg ? 'new-password' : 'current-password', placeholder: '••••••••', value: v.password, onChange: set('password') }),
      reg && h(Field, { id: 'reg-confirm', label: 'Şifre Tekrar', password: true, autoComplete: 'new-password', placeholder: '••••••••', value: v.confirm, onChange: set('confirm') }),
      !reg && h('div', { className: 'flex justify-end' }, h('a', { href: '#forgot', onClick: (e) => e.preventDefault(), className: 'text-[12px] font-semibold text-link hover:underline' }, 'Şifreni mi unuttun?')),
      h('button', { type: 'submit', className: 'btn-primary flex h-[46px] w-full items-center justify-center gap-2 rounded-[10px] font-heading text-[15px] font-semibold text-[#03140a] transition hover:brightness-110 active:scale-[0.99]' },
        reg ? 'Hesap Oluştur' : 'Giriş Yap', h(ArrowRight)));
  }

  const COPY = {
    login: { title: 'Tekrar hoş geldin', sub: 'Piyasaları takip etmeye devam et.', q: 'Hesabın yok mu?', swap: 'Kayıt ol', to: 'register' },
    register: { title: 'Hesap oluştur', sub: 'Duygu analizine hemen başla.', q: 'Zaten hesabın var mı?', swap: 'Giriş yap', to: 'login' }
  };

  function AuthPanel({ onLogin }) {
    const [mode, setMode] = useState('login');
    const [oauth, setOauth] = useState('');
    const c = COPY[mode];
    const tab = (id, label) => h('button', {
      key: id, role: 'tab', type: 'button', id: 'tab-' + id, 'aria-selected': mode === id, 'aria-controls': 'panel-' + id, onClick: () => setMode(id),
      className: 'h-[38px] rounded-lg border text-[13px] font-semibold transition-colors ' + (mode === id ? 'border-ink-strong bg-ink-active text-white' : 'border-transparent text-muted hover:text-soft')
    }, label);

    return h('div', { className: 'w-full max-w-[400px]' },
      h('div', { role: 'tablist', 'aria-label': 'Kimlik doğrulama', className: 'grid grid-cols-2 gap-1 rounded-xl border border-ink-line bg-ink-panel p-1' }, tab('login', 'Giriş Yap'), tab('register', 'Kayıt Ol')),
      h('div', { key: mode, role: 'tabpanel', id: 'panel-' + mode, 'aria-labelledby': 'tab-' + mode, className: 'fade-up' },
        h('header', { className: 'mb-6 mt-8' },
          h('h1', { className: 'm-0 font-heading text-[24px] font-semibold leading-tight text-white' }, c.title),
          h('p', { className: 'm-0 mt-1.5 text-[13px] text-muted' }, c.sub)),
        h(AuthForm, { mode, onLogin }),
        h('div', { role: 'separator', className: 'my-5 flex items-center gap-4' },
          h('span', { className: 'h-px flex-1 bg-ink-line' }),
          h('span', { className: 'text-[10px] font-medium uppercase tracking-[0.2em] text-muted' }, 'Veya'),
          h('span', { className: 'h-px flex-1 bg-ink-line' })),
        h('div', { className: 'space-y-2.5' },
          [['X (Twitter) ile devam et', XIcon], ['Reddit ile devam et', RedditIcon]].map(([label, Ico]) =>
            h('button', { key: label, type: 'button', onClick: () => setOauth(label.split(' ')[0] + (label.startsWith('X') ? ' (Twitter)' : '') + ' ile giriş henüz yapılandırılmadı (OAuth backend\'i Faz 3). Şimdilik e-posta formunu veya aşağıdaki demo rollerini kullan.'), className: 'flex h-[46px] w-full items-center justify-center gap-3 rounded-[10px] border border-ink-line bg-ink-panel text-[14px] font-semibold text-white transition-colors hover:border-ink-strong hover:bg-ink-active' }, h(Ico), label))),
        oauth && h('p', { role: 'status', className: 'fade-up m-0 mt-3 rounded-lg border border-hold/30 bg-hold/10 px-3 py-2 text-center text-[11.5px] leading-snug text-hold' }, oauth),
        /* Sunum için demo rolleri: yetki farkını (admin / user) tek tıkla göstermek için */
        h('div', { className: 'mt-5 rounded-xl border border-ink-line bg-ink-panel p-3' },
          h('p', { className: 'm-0 mb-2.5 text-center font-mono text-[9px] uppercase tracking-[0.2em] text-dim' }, 'Demo rolleri · sunum için'),
          h('div', { className: 'grid grid-cols-2 gap-2' },
            h('button', { type: 'button', id: 'demo-admin', onClick: () => onLogin({ name: 'COINFO Admin', email: 'admin@coinfo.io', role: 'admin' }),
              className: 'flex h-[42px] items-center justify-center gap-1.5 rounded-lg border border-ai/50 bg-ai/10 px-1.5 text-[11px] font-semibold text-[#A5B4FC] transition-colors hover:bg-ai/20' }, h(IShield, { className: 'h-4 w-4' }), 'Demo Admin olarak gir'),
            h('button', { type: 'button', id: 'demo-user', onClick: () => onLogin({ name: 'Demo Kullanıcı', email: 'user@coinfo.io', role: 'user' }),
              className: 'flex h-[42px] items-center justify-center gap-1.5 rounded-lg border border-ink-strong bg-ink-field px-1.5 text-[11px] font-semibold text-slate-200 transition-colors hover:border-link/50 hover:text-white' }, h(IUser, { className: 'h-4 w-4' }), 'Normal Kullanıcı olarak gir')),
          h('p', { className: 'm-0 mt-2 text-center text-[10px] leading-snug text-dim' }, 'Admin yalnızca Yönetici Paneli\'ni görür. admin@coinfo.io ile giriş de admin rolü verir.')),
        h('p', { className: 'm-0 mt-6 text-center text-[11px] leading-relaxed text-dim' },
          c.q + ' ',
          h('button', { type: 'button', onClick: () => setMode(c.to), className: 'font-semibold text-link hover:underline' }, c.swap),
          '. Devam ederek ',
          h('a', { href: '#terms', onClick: (e) => e.preventDefault(), className: 'font-semibold text-link hover:underline' }, 'Kullanım Koşulları'),
          "'nı kabul etmiş olursunuz.")));
  }

    return function AuthScreen({ onLogin }) {
      return h('main', { className: 'grid min-h-screen bg-ink md:grid-cols-[46fr_54fr]' },
        h(BrandPanel),
        h('section', { className: 'flex items-center justify-center px-4 py-10 sm:px-10' }, h(AuthPanel, { onLogin })));
    };
  })();

