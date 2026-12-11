  /* ===== includes/hooks.php — React kancaları: useMarket (canlı fiyat + mock yedek), useSettings (localStorage), useMedia, useWidth ===== */

  function useWidth() {
    const ref = useRef(null);
    const [w, setW] = useState(640);
    useLayoutEffect(() => {
      if (!ref.current) return undefined;
      setW(ref.current.clientWidth || 640);
      const ro = new ResizeObserver(() => ref.current && setW(ref.current.clientWidth || 640));
      ro.observe(ref.current);
      return () => ro.disconnect();
    }, []);
    return [ref, w];
  }

  /* ================= Piyasa durumu (canlı simülasyon) ================= */
function useMarket(lm) {
    const [m, setM] = useState(() => ASSETS.map((a) => ({ sym: a.sym, price: a.price, chg: a.chg, score: a.score })));
    useEffect(() => {
      const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (reduce) return undefined;
      const id = setInterval(() => {
        setM((prev) => prev.map((x) => ({
          ...x,
          price: x.price * (1 + (Math.random() - 0.5) * 0.0008),
          chg: Math.round((x.chg + (Math.random() - 0.5) * 0.12) * 10) / 10
        })));
      }, 2200);
      return () => clearInterval(id);
    }, []);
    // Canlı fiyat servisi (LiveMarket) varsa fiyat ve 24s değişim ondan gelir; yoksa/eksikse mock simülasyon sürer.
    return useMemo(() => (!lm || lm.source !== 'api' ? m : m.map((x) => {
      const p = lm.prices[x.sym];
      return p ? { ...x, price: p.price, chg: p.chg, vol: p.vol, live: true, stale: p.stale, delayed: p.delayed } : x;
    })), [m, lm]);
  }

  const STORE_KEY = 'coinfo-settings-v1';

  const DEFAULT_SETTINGS = {
    prefs: { al: true, sat: true, bekle: false, sentiment: true, price: false, weekly: true },
    watch: ['BTC', 'ETH', 'SOL', 'TSLA', 'NVDA'],
    profile: { name: 'COINFO Admin', email: 'admin@coinfo.io' },
    accounts: { x: true, reddit: false },
    theme: 'Koyu'
  };

  function useSettings() {
    const [s, setS] = useState(() => {
      try {
        const raw = window.localStorage.getItem(STORE_KEY);
        const th = window.localStorage.getItem('coinfo-theme');     // tema tercihi ayrı anahtarda da saklanır (header.php ile aynı kaynak)
        const themed = (o) => ({ ...o, theme: (th || o.theme) === 'Açık' ? 'Açık' : 'Koyu' });   // 'Sistem' yok: Koyu varsayılan
        if (raw) { const p = JSON.parse(raw); return themed({ ...DEFAULT_SETTINGS, ...p, prefs: { ...DEFAULT_SETTINGS.prefs, ...(p.prefs || {}) } }); }
        return themed(DEFAULT_SETTINGS);
      } catch (e) { /* depolama yok */ }
      return DEFAULT_SETTINGS;
    });
    useEffect(() => { try { window.localStorage.setItem(STORE_KEY, JSON.stringify(s)); } catch (e) { /* yok say */ } }, [s]);
    // Tema: Koyu / Açık → <html class="light-theme"> (header.php'deki window.coinfoApplyTheme) ve localStorage('coinfo-theme')
    useEffect(() => { try { if (window.coinfoApplyTheme) window.coinfoApplyTheme(s.theme); } catch (e) { /* yok say */ } }, [s.theme]);
    return [s, setS];
  }

  /* ================= Uygulama ================= */
function useMedia(query) {
    const [m, setM] = useState(() => (window.matchMedia ? window.matchMedia(query).matches : false));
    useEffect(() => {
      if (!window.matchMedia) return undefined;
      const mq = window.matchMedia(query);
      const f = () => setM(mq.matches);
      f();
      mq.addEventListener('change', f);
      return () => mq.removeEventListener('change', f);
    }, [query]);
    return m;
  }

