  /* ===== pages/ayarlar.php — Ayarlar: Profil (Çıkış Yap), Bildirim Tercihleri, Bağlı Hesaplar, Takip Listesi, Tehlikeli Alan ===== */

  /* ================= AYARLAR ================= */
const PREF_ROWS = [
    ['al', 'AL Sinyali', 'Güçlü alım sinyali geldiğinde bildir'],
    ['sat', 'SAT Sinyali', 'Güçlü satış sinyali geldiğinde bildir'],
    ['bekle', 'BEKLE Sinyali', 'Pozisyon bekleme sinyali'],
    ['sentiment', 'Duygu Uyarısı', 'Aşırı korku/açgözlülük eşiğinde bildir'],
    ['price', 'Fiyat Alarmı', 'Belirtilen fiyat seviyesine gelince bildir'],
    ['weekly', 'Haftalık Rapor', 'Her Pazartesi performans özeti']
  ];

  const rowCls = 'flex items-center justify-between gap-4 px-5 py-4';

  const btnOutline = 'inline-flex h-9 shrink-0 items-center justify-center gap-2 rounded-lg border px-4 text-[12px] font-semibold transition-colors ';

  const inputCls = 'h-10 w-full rounded-[10px] border bg-ink-field px-3 text-[13px] text-white outline-none placeholder:text-soft/60 focus:border-info focus:ring-1 focus:ring-info/40 ';

  const EMAIL_OK = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  function SettingsPage({ settings, setSettings, onOpen, onLogout }) {
    const { prefs, watch, profile, accounts, theme } = settings;
    const update = (p) => setSettings((s) => ({ ...s, ...p }));
    const [edit, setEdit] = useState(false);
    const [draft, setDraft] = useState(profile);
    const [errs, setErrs] = useState({});
    const [busy, setBusy] = useState('');
    const [confirm, setConfirm] = useState('');
    const [adding, setAdding] = useState(false);
    const [del, setDel] = useState('idle');
    const [saved, setSaved] = useState(false);
    useEffect(() => { if (!saved) return undefined; const t = setTimeout(() => setSaved(false), 3500); return () => clearTimeout(t); }, [saved]);
    const initials = profile.name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0].toUpperCase()).join('') || '?';

    function saveProfile(e) {
      e.preventDefault();
      const er = { name: draft.name.trim() ? '' : 'Ad soyad zorunludur.', email: EMAIL_OK.test(draft.email) ? '' : 'Geçerli bir e-posta adresi girin.' };
      setErrs(er);
      if (er.name || er.email) return;
      update({ profile: { name: draft.name.trim(), email: draft.email.trim() } });
      setEdit(false);
      setSaved(true);
    }
    function accountClick(key) {
      if (accounts[key]) {
        if (confirm === key) { update({ accounts: { ...accounts, [key]: false } }); setConfirm(''); }
        else { setConfirm(key); setTimeout(() => setConfirm((c) => (c === key ? '' : c)), 3000); }
        return;
      }
      setBusy(key);
      setTimeout(() => { setBusy(''); setSettings((s) => ({ ...s, accounts: { ...s.accounts, [key]: true } })); }, 900);
    }
    const accRows = [
      ['x', 'X (Twitter)', accounts.x ? 'Hesap bağlı (demo)' : 'Hesap bağlamak gerekmez: backend herkese açık tweetleri okur', 'X Bağla'],
      ['reddit', 'Reddit', accounts.reddit ? 'Hesap bağlı (demo)' : 'Hesap bağlamak gerekmez: backend herkese açık gönderileri okur', 'Reddit Bağla']
    ];
    const tone = (a) => ({ AL: 'text-buy-neon', BEKLE: 'text-hold', SAT: 'text-[#F97316]' }[sigName(a.signal)]);
    const rest = ASSETS.filter((a) => !watch.includes(a.sym));

    return h('div', { className: 'fade-up w-full' },
      h(PageHeader, { Ico: ISettings, tone: 'border-link/30 bg-link/10 text-link', title: 'Ayarlar', sub: 'Hesap ve bildirim tercihleriniz' }),
      h('div', { className: 'grid gap-5 lg:grid-cols-2 lg:items-start' },
      h('div', { className: 'flex min-w-0 flex-col gap-5' },

        /* Profil */
        h('section', { className: 'card overflow-hidden' },
          h(CardTitle, { Ico: IShield }, 'Profil'),
          edit
            ? h('form', { onSubmit: saveProfile, noValidate: true, className: 'flex flex-col gap-4 px-5 py-5' },
              h('div', null,
                h('label', { htmlFor: 'set-name', className: 'mb-1.5 block font-mono text-[10px] uppercase tracking-[0.16em] text-muted' }, 'Ad Soyad'),
                h('input', { id: 'set-name', value: draft.name, autoComplete: 'name', onChange: (e) => setDraft({ ...draft, name: e.target.value }), className: inputCls + (errs.name ? 'border-sell/70' : 'border-ink-line') }),
                errs.name && h('p', { role: 'alert', className: 'm-0 mt-1 text-[12px] text-sell' }, errs.name)),
              h('div', null,
                h('label', { htmlFor: 'set-email', className: 'mb-1.5 block font-mono text-[10px] uppercase tracking-[0.16em] text-muted' }, 'E-posta'),
                h('input', { id: 'set-email', type: 'email', value: draft.email, autoComplete: 'email', onChange: (e) => setDraft({ ...draft, email: e.target.value }), className: inputCls + (errs.email ? 'border-sell/70' : 'border-ink-line') }),
                errs.email && h('p', { role: 'alert', className: 'm-0 mt-1 text-[12px] text-sell' }, errs.email)),
              h('div', { className: 'flex justify-end gap-2' },
                h('button', { type: 'button', onClick: () => { setEdit(false); setErrs({}); }, className: btnOutline + 'border-ink-line text-soft hover:border-ink-strong hover:text-white' }, 'İptal'),
                h('button', { type: 'submit', className: btnOutline + 'border-buy/50 bg-buy/10 text-buy-neon hover:bg-buy/20' }, 'Profili Güncelle')))
            : h('div', { className: rowCls + ' flex-wrap' },
              h('div', { className: 'flex min-w-0 items-center gap-4' },
                h('span', { className: 'flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-link to-info font-heading text-[18px] font-bold text-white' }, initials),
                h('div', { className: 'min-w-0' },
                  h('p', { className: 'm-0 truncate font-heading text-[16px] font-semibold text-white' }, profile.name),
                  h('p', { className: 'm-0 mt-0.5 truncate font-mono text-[11px] text-link' }, profile.email),
                  h('p', { className: 'm-0 mt-1 font-mono text-[10px] text-dim' }, 'Üye: Ocak 2025 · ', h('span', { className: 'text-buy-neon' }, 'Pro Plan')))),
              h('div', { className: 'flex shrink-0 items-center gap-2' },
                h('button', { type: 'button', onClick: () => { setDraft(profile); setErrs({}); setEdit(true); setSaved(false); }, className: btnOutline + 'border-ink-line text-soft hover:border-ink-strong hover:text-white' }, 'Profili Güncelle'),
                h('button', { type: 'button', onClick: onLogout, className: btnOutline + 'gap-1.5 border-sell/60 bg-sell/10 text-sell hover:bg-sell hover:text-white' }, h(ILogOut, { className: 'h-3.5 w-3.5' }), 'Çıkış Yap')))),

        saved && h('p', { role: 'status', className: 'fade-up m-0 -mb-2 flex items-center gap-2 rounded-lg border border-buy/40 bg-buy/10 px-4 py-2.5 text-[12.5px] text-buy-neon' }, h(ITick, { className: 'h-4 w-4' }), 'Profil güncellendi: ' + profile.name + ' · ' + profile.email),

        /* Bildirimler */
        h('section', { className: 'card overflow-hidden' },
          h(CardTitle, { Ico: IBell }, 'Bildirimler'),
          PREF_ROWS.map(([k, t, d], i) => h('div', { key: k, className: rowCls + (i ? ' border-t border-ink-line' : '') },
            h('div', { className: 'min-w-0' }, h('p', { className: 'm-0 text-[14px] font-medium text-slate-200' }, t), h('p', { className: 'm-0 mt-0.5 font-mono text-[10px] text-dim' }, d)),
            h(Toggle, { on: prefs[k], label: t, onChange: (v) => update({ prefs: { ...prefs, [k]: v } }) })))),

      ),
      h('div', { className: 'flex min-w-0 flex-col gap-5' },
        /* Bağlı hesaplar */
        h('section', { className: 'card overflow-hidden' },
          h(CardTitle, { Ico: ILink }, 'Bağlı hesaplar'),
          accRows.map(([key, name, desc, label], i) => {
            const on = accounts[key], wait = busy === key, ask = confirm === key;
            return h('div', { key: key, className: rowCls + (i ? ' border-t border-ink-line' : '') },
              h('div', { className: 'min-w-0' }, h('p', { className: 'm-0 text-[14px] font-medium text-slate-200' }, name), h('p', { className: 'm-0 mt-0.5 font-mono text-[10px] text-dim' }, desc)),
              h('button', { type: 'button', disabled: wait, onClick: () => accountClick(key), 'aria-live': 'polite',
                className: btnOutline + (ask ? 'border-sell/50 bg-sell/10 text-sell' : on ? 'border-buy/50 bg-buy/10 text-buy-neon' : 'border-ink-line text-soft hover:border-ink-strong hover:text-white') },
                wait ? h(ISpin) : ask ? null : on ? h(ITick, { className: 'h-3.5 w-3.5' }) : h(ILink, { className: 'h-3.5 w-3.5' }),
                wait ? 'Bağlanıyor' : ask ? 'Bağlantıyı kes?' : on ? 'Bağlı' : label));
          }),
          h('p', { className: 'm-0 border-t border-ink-line px-5 py-3 font-mono text-[10px] text-dim' }, 'Canlı veri toplama hesap bağlamadan çalışır (Reddit .json + X/Nitter RSS). Bu anahtarlar şimdilik demo; gerçek OAuth ileride eklenecek.')),

        /* Takip listesi */
        h('section', { className: 'card overflow-hidden' },
          h(CardTitle, { Ico: IStar, right: watch.length + ' varlık' }, 'Takip listesi'),
          watch.length === 0 && h('p', { className: 'm-0 px-5 py-6 text-center text-[13px] text-muted' }, 'Takip listen boş. Aşağıdan varlık ekleyebilirsin.'),
          watch.map((sym, i) => {
            const a = ASSETS.find((x) => x.sym === sym);
            return h('div', { key: sym, className: 'flex items-center transition-colors hover:bg-white/[0.02] ' + (i ? 'border-t border-ink-line' : '') },
              h('button', { type: 'button', onClick: () => onOpen(sym), className: 'flex min-w-0 flex-1 items-center gap-3 py-3.5 pl-5 text-left' },
                h(SymBadge, { a }),
                h('span', { className: 'min-w-0 flex-1' }, h('span', { className: 'block font-heading text-[14px] font-semibold text-white' }, a.sym), h('span', { className: 'block truncate font-mono text-[10px] text-dim' }, a.name)),
                h('span', { className: 'font-mono text-[11px] tabular-nums ' + tone(a) }, 'Duygu: ' + a.score),
                h(SigPill, { name: sigName(a.signal) })),
              h('button', { type: 'button', 'aria-label': a.sym + ' takip listesinden çıkar', onClick: () => update({ watch: watch.filter((w) => w !== sym) }), className: 'mx-3 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-dim transition-colors hover:bg-white/[0.05] hover:text-sell' }, h(ICross, { className: 'h-4 w-4' })));
          }),
          h('div', { className: 'border-t border-ink-line px-5 py-3' },
            rest.length === 0
              ? h('p', { className: 'm-0 font-mono text-[10px] text-dim' }, 'Tüm varlıklar listede.')
              : h('div', null,
                h('button', { type: 'button', 'aria-expanded': adding, onClick: () => setAdding(!adding), className: 'inline-flex items-center gap-1.5 font-mono text-[11px] text-link hover:underline' }, h(IPlus, { className: 'h-3.5 w-3.5' }), 'Varlık ekle'),
                adding && h('div', { className: 'fade-up mt-3 flex flex-wrap gap-2' }, rest.map((a) => h('button', { key: a.sym, type: 'button', onClick: () => update({ watch: watch.concat(a.sym) }), className: 'flex items-center gap-1.5 rounded-lg border border-ink-line px-2.5 py-1.5 font-mono text-[11px] text-soft transition-colors hover:border-ink-strong hover:text-white' }, h(IPlus, { className: 'h-3 w-3' }), a.sym)))))),

        /* Görünüm */
        h('section', { className: 'card overflow-hidden' },
          h(CardTitle, { Ico: IEye }, 'Görünüm'),
          h('div', { className: rowCls },
            h('div', null, h('p', { className: 'm-0 text-[14px] font-medium text-slate-200' }, 'Tema'), h('p', { className: 'm-0 mt-0.5 font-mono text-[10px] text-dim' }, 'Arayüz renk teması')),
            h(Seg, { label: 'Tema', options: ['Koyu', 'Açık'], value: theme === 'Açık' ? 'Açık' : 'Koyu', onChange: (v) => update({ theme: v }) }))),

        /* Tehlikeli alan */
        h('section', { className: 'overflow-hidden rounded-2xl border border-sell/30 bg-[#0d0710]' },
          h('p', { className: 'm-0 px-5 pt-4 font-mono text-[10px] uppercase tracking-[0.2em] text-sell' }, 'Tehlikeli alan'),
          h('div', { className: rowCls },
            h('div', { className: 'min-w-0' }, h('p', { className: 'm-0 text-[14px] font-medium text-slate-200' }, 'Oturumu Kapat'), h('p', { className: 'm-0 mt-0.5 font-mono text-[10px] text-dim' }, 'Hesabınızdan çıkış yapıp giriş ekranına dönün.')),
            h('button', { type: 'button', onClick: onLogout, className: btnOutline + 'gap-1.5 border-sell bg-sell text-white hover:brightness-110' }, h(ILogOut, { className: 'h-3.5 w-3.5' }), 'Çıkış Yap')),
          h('div', { className: rowCls },
            h('div', { className: 'min-w-0' }, h('p', { className: 'm-0 text-[14px] font-medium text-slate-200' }, 'Hesabı Sil'), h('p', { className: 'm-0 mt-0.5 font-mono text-[10px] text-dim' }, 'Tüm verileriniz kalıcı olarak silinir.')),
            del === 'idle' && h('button', { type: 'button', onClick: () => setDel('ask'), className: btnOutline + 'border-sell/60 text-sell hover:bg-sell/10' }, 'Hesabı Sil')),
          del === 'ask' && h('div', { role: 'alertdialog', 'aria-label': 'Hesap silme onayı', className: 'fade-up flex flex-wrap items-center justify-between gap-3 border-t border-sell/20 px-5 py-4' },
            h('p', { className: 'm-0 text-[13px] text-slate-200' }, 'Emin misiniz? Bu işlem geri alınamaz.'),
            h('div', { className: 'flex gap-2' },
              h('button', { type: 'button', onClick: () => setDel('idle'), className: btnOutline + 'border-ink-line text-soft hover:text-white' }, 'Vazgeç'),
              h('button', { type: 'button', onClick: () => setDel('done'), className: btnOutline + 'border-sell bg-sell text-white hover:brightness-110' }, 'Evet, sil'))),
          del === 'done' && h('p', { role: 'status', className: 'fade-up m-0 border-t border-sell/20 px-5 py-4 font-mono text-[11px] text-hold' }, 'Demo: silme isteği alındı. Backend bağlı olmadığı için hiçbir veri silinmedi.')))));
  }

