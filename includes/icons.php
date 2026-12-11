  /* ===== includes/icons.php — Lucide tabanlı satır içi SVG ikon bileşenleri (Icon, IGrid, IBell, IShield, ILogOut ...) ===== */

  /* ================= İkonlar ================= */
function Icon({ paths, className = 'h-4 w-4', sw = 2, children }) {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: sw, strokeLinecap: 'round', strokeLinejoin: 'round', className, 'aria-hidden': true },
      (paths || []).map((d, i) => h('path', { key: i, d })), children);
  }

  const mk = (paths, extra) => (p) => h(Icon, { ...p, paths }, extra);

  const IGrid = (p) => h(Icon, { ...p }, [[3, 3], [14, 3], [14, 14], [3, 14]].map(([x, y]) => h('rect', { key: x + '-' + y, x, y, width: 7, height: 7, rx: 1 })));

  const IGlobe = (p) => h(Icon, { ...p, paths: ['M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20', 'M2 12h20'] }, h('circle', { cx: 12, cy: 12, r: 10 }));

  const IInfo = (p) => h(Icon, { ...p, paths: ['M12 16v-4', 'M12 8h.01'] }, h('circle', { cx: 12, cy: 12, r: 10 }));

  const IActivity = mk(['M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2']);

  const IZap = mk(['M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z']);

  const ISettings = (p) => h(Icon, { ...p, paths: ['M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z'] }, h('circle', { cx: 12, cy: 12, r: 3 }));

  const ISearch = (p) => h(Icon, { ...p, paths: ['m21 21-4.3-4.3'] }, h('circle', { cx: 11, cy: 11, r: 8 }));

  const IBell = mk(['M10.268 21a2 2 0 0 0 3.464 0', 'M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326']);

  const IUser = (p) => h(Icon, { ...p, paths: ['M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2'] }, h('circle', { cx: 12, cy: 7, r: 4 }));

  const IUp = mk(['M7 7h10v10', 'M7 17 17 7']);

  const IDown = mk(['M7 7l10 10', 'M17 7v10H7']);

  const ITrendUp = mk(['M16 7h6v6', 'm22 7-8.5 8.5-5-5L2 17']);

  const ITrendDown = mk(['M16 17h6v-6', 'm22 17-8.5-8.5-5 5L2 7']);

  const IMinus = mk(['M5 12h14']);

  const XIcon = () => h('svg', { viewBox: '0 0 24 24', fill: 'currentColor', className: 'h-3.5 w-3.5', 'aria-hidden': true },
    h('path', { d: 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z' }));

  const RedditIcon = () => h('svg', { viewBox: '0 0 24 24', fill: '#FF5A1F', className: 'h-4 w-4', 'aria-hidden': true },
    h('path', { d: 'M12 0C5.373 0 0 5.373 0 12c0 6.628 5.373 12 12 12s12-5.372 12-12c0-6.627-5.373-12-12-12zm6.066 13.71c.147.307.22.64.22.99 0 2.54-2.96 4.6-6.61 4.6s-6.61-2.06-6.61-4.6c0-.35.073-.683.22-.99a1.5 1.5 0 1 1 1.68-2.4c1.04-.7 2.43-1.15 3.99-1.2l.8-3.8a.34.34 0 0 1 .4-.26l2.6.55a1.1 1.1 0 1 1-.12.57l-2.3-.49-.7 3.3c1.52.07 2.88.52 3.9 1.2a1.5 1.5 0 1 1 1.53 2.53zM9 12.5a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2zm5.9 3.1c-.07-.07-.74.6-2.9.6s-2.83-.67-2.9-.6a.3.3 0 0 0 0 .42c.5.5 1.5.86 2.9.86s2.4-.36 2.9-.86a.3.3 0 0 0 0-.42zM15 12.5a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2z' }));

  /* ================= Navbar ================= */
  /* ================= Ayarlar + Bildirimler: ortak durum ================= */
const IShield = mk(['M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z']);

  const ILink = mk(['M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71', 'M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71']);

  const IStar = mk(['M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z']);

  const IEye = (p) => h(Icon, { ...p, paths: ['M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0'] }, h('circle', { cx: 12, cy: 12, r: 3 }));

  const ILogOut = mk(['M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4', 'm16 17 5-5-5-5', 'M21 12H9']);

  const ITick = mk(['M20 6 9 17l-5-5']);

  const ICross = mk(['M18 6 6 18', 'm6 6 12 12']);

  const IPlus = mk(['M5 12h14', 'M12 5v14']);

  const IAlert = mk(['m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3', 'M12 9v4', 'M12 17h.01']);

  const IFile = mk(['M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z', 'M14 2v4a2 2 0 0 0 2 2h4', 'M10 9H8', 'M16 13H8', 'M16 17H8']);

  const IDollar = mk(['M12 2v20', 'M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6']);

  const ISpin = () => h('svg', { viewBox: '0 0 24 24', className: 'h-3.5 w-3.5 animate-spin', fill: 'none', stroke: 'currentColor', strokeWidth: 2.5, 'aria-hidden': true }, h('path', { d: 'M21 12a9 9 0 1 1-6.2-8.56', strokeLinecap: 'round' }));

  /* ================= Ortak: küçük bileşenler ================= */
const IMsg = mk(['M7.9 20A9 9 0 1 0 4 16.1L2 22Z']);

  const IFilter = mk(['M22 3H2l8 9.46V19l4 2v-8.54z']);

  const IBars = mk(['M3 3v16a2 2 0 0 0 2 2h16', 'M7 16v-3', 'M12 16V8', 'M17 16v-6']);

  const IFlame = mk(['M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z']);

  const IClock = (p) => h(Icon, { ...p, paths: ['M12 6v6l4 2'] }, h('circle', { cx: 12, cy: 12, r: 10 }));

  const ICheck = (p) => h(Icon, { ...p, paths: ['m9 12 2 2 4-4'] }, h('circle', { cx: 12, cy: 12, r: 10 }));

  const IXCircle = (p) => h(Icon, { ...p, paths: ['m15 9-6 6', 'm9 9 6 6'] }, h('circle', { cx: 12, cy: 12, r: 10 }));

  const IGridView = (p) => h(Icon, { ...p }, [[3, 3], [14, 3], [14, 14], [3, 14]].map(([x, y]) => h('rect', { key: x + '-' + y, x, y, width: 7, height: 7, rx: 1 })));

  const IList = mk(['M8 6h13', 'M8 12h13', 'M8 18h13', 'M3 6h.01', 'M3 12h.01', 'M3 18h.01']);

const INews = mk(['M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2', 'M18 14h-8', 'M15 18h-5', 'M10 6h8v4h-8V6Z']);

  const IRefresh = mk(['M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8', 'M21 3v5h-5', 'M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16', 'M8 16H3v5']);

  const IExternal = mk(['M15 3h6v6', 'M10 14 21 3', 'M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6']);

