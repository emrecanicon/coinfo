<?php
/**
 * COINFO — index.php (ana yönlendirici / layout)
 *
 * Sayfa parçaları PHP include ile tek bir uygulama betiğinde birleştirilir.
 * Yönlendirme istemci tarafındadır (hash): #giris, #dashboard, #piyasalar, #endeks, #sinyaller, #ayarlar, #admin.
 * Oturum yoksa her zaman #giris gösterilir (sessionStorage, demo).
 */
require_once __DIR__ . '/includes/header.php';   // <head>, CDN'ler, stiller, uygulama betiğinin açılışı

// --- Veri, yardımcılar, kancalar, ortak bileşenler ---
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/api.php';         // FastAPI istemcisi + hata toleransı + canlı skor deposu
require_once __DIR__ . '/includes/hooks.php';
require_once __DIR__ . '/includes/components.php';

// --- Üst bar, fiyat bandı, bildirimler ---
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/navbar.php';

// --- Sayfalar ---
require_once __DIR__ . '/pages/giris.php';
require_once __DIR__ . '/pages/dashboard.php';
require_once __DIR__ . '/pages/piyasalar.php';
require_once __DIR__ . '/pages/endeks.php';
require_once __DIR__ . '/pages/sinyaller.php';
require_once __DIR__ . '/pages/hakkimizda.php';
require_once __DIR__ . '/pages/ayarlar.php';
require_once __DIR__ . '/pages/admin.php';
?>
  /* ===== Ana yönlendirici: oturum + sayfa seçimi + uygulama kabuğu ===== */

  const HASH = { dashboard: 'dashboard', markets: 'piyasalar', index: 'endeks', signals: 'sinyaller', about: 'hakkimizda', settings: 'ayarlar', admin: 'admin' };

  const SESSION_KEY = 'coinfo-session';

  /* Mock rol sistemi: 'admin' | 'user'. Rol, oturumla birlikte sessionStorage'da tutulur (demo).
     Gerçek sistemde rol JWT/oturum içinde sunucudan gelir ve her admin API çağrısında SUNUCUDA doğrulanır. */
  const ROLE_KEY = 'coinfo-role';
  const ADMIN_EMAIL = 'admin@coinfo.io';

  function readRole() {
    try { return window.sessionStorage.getItem(ROLE_KEY) === 'admin' ? 'admin' : 'user'; } catch (e) { return 'user'; }
  }

  function writeRole(role) {
    try { if (role) window.sessionStorage.setItem(ROLE_KEY, role); else window.sessionStorage.removeItem(ROLE_KEY); } catch (e) { /* depolama kapalı */ }
  }

  // Rol kuralı: admin@coinfo.io ile giriş → 'admin'. Yeni kayıt ve diğer tüm girişler → 'user'.
  function roleFor(user) {
    if (user && user.role) return user.role === 'admin' ? 'admin' : 'user';
    if (user && !user.register && String(user.email || '').trim().toLowerCase() === ADMIN_EMAIL) return 'admin';
    return 'user';
  }

  function readSession() {
    try { return window.sessionStorage.getItem(SESSION_KEY) === '1'; } catch (e) { return false; }
  }

  function writeSession(on) {
    try { if (on) window.sessionStorage.setItem(SESSION_KEY, '1'); else window.sessionStorage.removeItem(SESSION_KEY); } catch (e) { /* depolama kapalı */ }
  }

  function setHash(t) {
    try { window.history.replaceState(null, '', '#' + t); } catch (e) { try { window.location.hash = t; } catch (e2) { /* sandbox */ } }
  }

  // Oturum yoksa her zaman 'login'; varsa hash'e göre sayfa (boş/bilinmeyen → dashboard).
function pageFromHash(authed, role) {
    if (!authed) return 'login';
    try {
      const t = (window.location.hash || '').slice(1);
      const pg = Object.keys(HASH).find((k) => HASH[k] === t) || 'dashboard';
      if (pg === 'admin' && role !== 'admin') return 'dashboard';   // yetkisiz #admin → Dashboard
      return pg;
    } catch (e) { return 'dashboard'; }
  }

  /* ===== Hata sınırı: bir bileşen çökse bile uygulama iskeleti (navbar, ticker, sayfa çerçevesi) ekranda kalır ===== */
  class ErrorBoundary extends React.Component {
    constructor(props) { super(props); this.state = { err: null }; }
    static getDerivedStateFromError(err) { return { err: err || new Error('bilinmeyen hata') }; }
    componentDidCatch(err) { try { console.error('[COINFO] ' + (this.props.name || 'bileşen') + ' çizilemedi:', err); } catch (e) { /* yoksay */ } }
    render() {
      if (!this.state.err) return this.props.children;
      if (this.props.silent) return null;
      const msg = String((this.state.err && this.state.err.message) || this.state.err).slice(0, 160);
      return h('div', { role: 'alert', className: 'page-w py-8' },
        h('div', { className: 'card px-5 py-6 text-center' },
          h('p', { className: 'm-0 font-heading text-[15px] font-semibold text-white' }, (this.props.name || 'Bu bölüm') + ' şu an yüklenemedi'),
          h('p', { className: 'm-0 mt-2 font-mono text-[11px] text-muted' }, msg),
          h('button', { type: 'button', className: 'btn-primary mt-4 rounded-lg px-4 py-2 text-[13px] font-semibold text-black', onClick: () => this.setState({ err: null }) }, 'Yeniden dene')));
    }
  }
  function Safe(props) { return h(ErrorBoundary, { name: props.name, silent: props.silent }, props.children); }

  const DENIED_MSG = 'Yönetici paneline erişim yetkiniz yok. Dashboard\'a yönlendirildiniz.';

  function App() {
    const lm = useLiveMarket();          // canlı fiyatlar (/market/*); servis yoksa source='mock'
    const ls = useLiveSignals();         // algoritmik sinyaller (/signals/latest)
    const rawMarket = useMarket(lm);
    const api = useApiStatus();          // backend bağlantı durumu: live / fallback / mock
    const live = useLiveScores();        // FinBERT'ten gelen canlı duygu skorları (API kapalıysa source='mock')
    // Piyasa verisinde duygu skoru: canlı skor varsa onu kullan (ticker bandı vb.), yoksa mock
    const market = useMemo(() => rawMarket.map((x) => (live.scores[x.sym] ? { ...x, score: live.scores[x.sym].score } : x)), [rawMarket, live]);
    const [settings, setSettings] = useSettings();
    const [notifs, setNotifs] = useState(seedNotifs);
    const [authed, setAuthed] = useState(readSession);
    const [role, setRole] = useState(readRole);
    const [notice, setNotice] = useState(null);
    const [page, setPage] = useState(() => pageFromHash(readSession(), readRole()));
    const [sym, setSym] = useState('BTC');

    // Yeni bildirimler yalnızca açık olan tercihlere ve takip listesine göre üretilir.
    useEffect(() => {
      const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (reduce) return undefined;
      const id = setInterval(() => {
        const n = makeNotif(settings.prefs, settings.watch);
        if (!n) return;
        setNotifs((l) => (l.length && l[0].text === n.text ? l : [n].concat(l).slice(0, 25)));
      }, 45000);
      return () => clearInterval(id);
    }, [settings.prefs, settings.watch]);

    // Yetki kontrolü: admin olmayan kullanıcı 'admin' sayfasına gidemez; Dashboard'a yönlendirilir ve uyarı gösterilir.
    function go(id) {
      if (id === 'admin' && role !== 'admin') { id = 'dashboard'; setNotice(DENIED_MSG); }
      setPage(id);
      window.scrollTo(0, 0);
      setHash(HASH[id]);
    }
    function login(user) {
      const r = roleFor(user);
      writeSession(true);
      writeRole(r);
      setRole(r);
      setNotice(null);
      setSettings((st) => {
        let name = (user && user.name) || '', email = (user && user.email) || '';
        // Rol değişince önceki oturumun admin profili normal kullanıcıya sızmasın.
        const adminProfile = st.profile.email === ADMIN_EMAIL;
        if (r === 'admin') { name = name || 'COINFO Admin'; email = email || ADMIN_EMAIL; }
        else if (!name && !email && adminProfile) { name = 'Demo Kullanıcı'; email = 'user@coinfo.io'; }
        else if (!name && email) name = email.split('@')[0];
        return { ...st, profile: { ...st.profile, name: name || st.profile.name, email: email || st.profile.email } };
      });
      setAuthed(true);
      setPage('dashboard');
      window.scrollTo(0, 0);
      setHash('dashboard');
    }
    function logout() {
      writeSession(false);
      writeRole(null);
      setRole('user');
      setNotice(null);
      setAuthed(false);
      setPage('login');
      window.scrollTo(0, 0);
      setHash('giris');
    }
    // Giriş yapıldığında backend sağlık kontrolü + canlı skor yenileme başlar; çıkışta durur.
    useEffect(() => {
      if (!authed) return undefined;
      const safe = (fn) => { try { fn(); } catch (e) { try { console.error('[COINFO] başlatma hatası:', e); } catch (e2) { /* yoksay */ } } };
      [Api, LiveScores, LiveMarket, LiveSignals, LiveSocial].forEach((st) => safe(() => st.start()));   // biri başlayamasa da diğerleri çalışır
      return () => { [LiveSocial, LiveSignals, LiveMarket, LiveScores, Api].forEach((st) => safe(() => st.stop())); };
    }, [authed]);
    // Oturum yokken giriş ekranı (#giris); tarayıcı geri/ileri ve elle hash değişikliği de bu kurala uyar.
    // Elle yazılan / geri-ileri ile değişen hash de aynı yetki kuralına tabidir.
    useEffect(() => {
      const sync = () => {
        if (!readSession()) { if (window.location.hash !== '#giris') setHash('giris'); return; }
        const pg = pageFromHash(true, role);
        if (window.location.hash === '#admin' && pg !== 'admin') { setHash('dashboard'); setNotice(DENIED_MSG); }
        setPage(pg);
      };
      if (!authed) setHash('giris'); else sync();
      window.addEventListener('hashchange', sync);
      return () => window.removeEventListener('hashchange', sync);
    }, [authed, role]);
    useEffect(() => {
      if (!notice) return undefined;
      const id = setTimeout(() => setNotice(null), 5000);
      return () => clearTimeout(id);
    }, [notice]);
    function openAsset(s) { setSym(s); go('dashboard'); }

    if (!authed || page === 'login') return h(AuthScreen, { onLogin: login });
    let body;
    if (page === 'dashboard') body = h(Safe, { name: 'Dashboard', key: 'dashboard' }, h(DashboardPage, { market, live, api, lm, ls, watch: settings.watch, sym, setSym, onEditWatch: () => go('settings') }));
    else {
      const view = page === 'markets' ? h(MarketsPage, { market, lm, ls, live, onOpen: openAsset })
        : page === 'index' ? h(IndexPage, { onOpen: openAsset, live, api })
        : page === 'signals' ? h(SignalsPage, { market, lm, ls })
        : page === 'about' ? h(AboutPage, { onNav: go })
        : page === 'admin' ? h(AdminPage, { role, api })
        : h(SettingsPage, { settings, setSettings, onOpen: openAsset, onLogout: logout });
      body = h('main', { key: page, className: 'page-w pb-12 pt-6 wide:pt-8' }, h(Safe, { name: 'Sayfa', key: page }, view));
    }
    return h('div', { className: 'min-h-screen bg-ink' },
      h('div', { className: 'sticky z-40', style: { top: 'env(safe-area-inset-top, 0px)' } },
        h('header', { className: 'relative z-50 border-b border-ink-line bg-ink-deep/95 backdrop-blur' },
          h(Safe, { name: 'Menü' }, h(Navbar, { page, role, api, onNav: go, market, profile: settings.profile, onOpenAsset: openAsset, bell: { notifs, setNotifs, onOpenAsset: openAsset, onSeeAll: () => go('settings') } }))),
        h(Safe, { name: 'Fiyat bandı', silent: true }, h(TickerStrip, { market, lm }))),
      body,
      h('footer', { className: 'page-w border-t border-ink-line pb-8 pt-5 text-center' },
        h('p', { className: 'm-0 text-[11px] leading-relaxed text-dim' }, 'COINFO yatırım tavsiyesi vermez. Skorlar ve sinyaller yalnızca bilgilendirme ve karar destek amaçlıdır; kripto ve hisse yatırımları yüksek risk taşır.',
          ' ', h('a', { href: '#hakkimizda', onClick: (e) => { e.preventDefault(); go('about'); }, className: 'text-link hover:underline' }, 'Hakkımızda'))),
      notice && h('div', { role: 'alert', className: 'fade-up fixed bottom-6 right-6 z-[60] flex max-w-[380px] items-start gap-3 rounded-xl border border-sell/50 bg-[#1a0b12] px-4 py-3 shadow-[0_20px_60px_-12px_rgba(0,0,0,0.8)]' },
        h('span', { className: 'mt-0.5 text-sell' }, h(IShield, { className: 'h-4 w-4' })),
        h('p', { className: 'm-0 flex-1 text-[13px] leading-snug text-slate-200' }, notice),
        h('button', { type: 'button', onClick: () => setNotice(null), 'aria-label': 'Kapat', className: 'text-muted hover:text-white' }, h(ICross, { className: 'h-3.5 w-3.5' }))));
  }

  try {
    ReactDOM.createRoot(document.getElementById('root')).render(h(ErrorBoundary, { name: 'Uygulama' }, h(App)));
  } catch (e) {
    if (window.__coinfoFail) window.__coinfoFail(e);
  }
})();
</script>
</body>
</html>
