<?php
/**
 * includes/header.php
 * HTML <head>, Tailwind CDN + tema ayarları, CSS stilleri, React CDN ve uygulamanın JS çatısı.
 * (Uygulama betiği burada açılır, index.php içinde kapanır.)
 */
require_once __DIR__ . '/config.php';   // backend API adresi + istemci ayarları (tek kaynak)
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#020817">
<title>COINFO | Sosyal Medya Duygu Analizi &amp; Sinyal Platformu</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
<!-- Tailwind CSS (CDN). İkonlar: Lucide yolları includes/icons.php içinde satır içi SVG olarak gömülüdür (ek CDN gerekmez). -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      screens: { sm: '640px', md: '768px', lg: '1024px', xl: '1280px', wide: '1440px', '2xl': '1536px', ultra: '1800px' },
      extend: {
        colors: {
          ink: { DEFAULT: '#020817', deep: '#030a14', navy: '#0B192C', panel: '#060e1c', field: '#0b1626', active: '#101f3a', line: '#14274a', strong: '#25406b' },
          muted: '#3b5278', dim: '#2a4268', soft: '#8296b8',
          buy: { DEFAULT: '#10B981', neon: '#00E676' },
          sell: '#EF4444', hold: '#F59E0B', ai: '#6366F1', info: '#3B82F6', link: '#0EA5E9'
        },
        fontFamily: {
          sans: ['Inter', 'system-ui', 'sans-serif'],
          heading: ['Outfit', 'Inter', 'sans-serif'],
          mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace']
        }
      }
    }
  };
</script>
<style>
  /* Yerleşim: sabit üst bar + kayan ticker + varlık sekmeleri; içerik 1100px kapta, lg'de 1fr + 300px iki sütun.
     Varsayılan tema Koyu (Dark Tech); Açık tema aşağıdaki html.light-theme kurallarıyla. */
  :root {
    --bg: #020817;
    --fg: #ffffff;
    --line: #14274a;
    --buy: #00E676;
    --sell: #EF4444;
    --hold: #F59E0B;
    --link: #0EA5E9;
    color-scheme: dark;
  }
  html, body { background: var(--bg); color: var(--fg); margin: 0; }
  body { font-family: Inter, system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
  .fade-up { animation: fadeUp .3s ease-out both; }
  @keyframes fadeUp { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }
  .marquee { display: flex; width: max-content; animation: marquee 70s linear infinite; }
  .marquee-wrap:hover .marquee { animation-play-state: paused; }
  @keyframes marquee { from { transform: translateX(0); } to { transform: translateX(-50%); } }
  .pulse-dot { animation: pulseDot 1.8s ease-in-out infinite; }
  @keyframes pulseDot { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }
  .no-scrollbar { scrollbar-width: none; }
  .no-scrollbar::-webkit-scrollbar { display: none; }
  .card { background: #060e1c; border: 1px solid #14274a; border-radius: 16px; transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease; }
  .lift:hover { transform: translateY(-2px); border-color: #25406b; box-shadow: 0 14px 34px -18px rgba(14,165,233,.35); }
  .page-w { width: 100%; max-width: 1680px; margin-inline: auto; padding-inline: 16px; }
  @media (min-width: 640px) { .page-w { padding-inline: 24px; } }
  @media (min-width: 1440px) { .page-w { padding-inline: 32px; } }
  .brand-glow { background: radial-gradient(circle, rgba(14,165,233,.16) 0%, rgba(16,185,129,.06) 40%, transparent 70%); }
  .btn-primary { background: linear-gradient(90deg, #00E676, #0BBF6E); box-shadow: 0 0 24px -6px rgba(0,230,118,.45); }
  input:-webkit-autofill { -webkit-box-shadow: 0 0 0 1000px #0b1626 inset; -webkit-text-fill-color: #fff; caret-color: #fff; }
  :focus-visible { outline: 2px solid #3B82F6; outline-offset: 2px; }
  @media (prefers-reduced-motion: reduce) {
    .marquee { animation: none; }
    .marquee-wrap { overflow-x: auto; }
    .fade-up, .pulse-dot { animation: none; }
    .lift:hover { transform: none; }
    * { transition: none !important; }
  }

  /* ===== Açık tema (.light-theme, <html> üzerinde). Tailwind CDN yardımcı sınıflarını (daha yüksek özgüllükle) açık renklere çevirir.
     Seçim Ayarlar > Görünüm'den yapılır ve localStorage('coinfo-theme') içinde saklanır; Koyu = sınıf yok (varsayılan). ===== */
  html.light-theme { --bg: #F8FAFC; --fg: #0f172a; --line: #e2e8f0; color-scheme: light; }
  html.light-theme, html.light-theme body { background: #F8FAFC; color: #0f172a; }
  html.light-theme .bg-ink { background-color: #F8FAFC; }
  html.light-theme [class*="bg-ink-deep"] { background-color: rgba(255,255,255,.96); }
  html.light-theme .bg-ink-deep { background-color: #f1f5f9; }
  html.light-theme [class*="bg-ink-panel"], html.light-theme .card { background-color: #FFFFFF; }
  html.light-theme .card { border-color: #e2e8f0; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
  html.light-theme .lift:hover { border-color: #94a3b8; box-shadow: 0 14px 34px -18px rgba(15,23,42,.25); }
  html.light-theme [class*="bg-ink-field"] { background-color: #f1f5f9; }
  html.light-theme .bg-ink-active { background-color: #e2e8f0; }
  html.light-theme .bg-ink-line { background-color: #e2e8f0; }
  html.light-theme [class*="border-ink-line"], html.light-theme .border-ink-line { border-color: #e2e8f0; }
  html.light-theme .border-ink-strong { border-color: #cbd5e1; }
  html.light-theme [class*="bg-[#060e1c]"], html.light-theme [class*="bg-[#01040b]"], html.light-theme [class*="bg-[#0d0710]"], html.light-theme [class*="bg-[#1a0b12]"] { background-color: #FFFFFF; }
  html.light-theme [class*="bg-[#1c2a4a]"], html.light-theme [class*="bg-[#475569]"] { background-color: #cbd5e1; }
  /* yazılar */
  html.light-theme .text-white { color: #0f172a; }
  html.light-theme .text-slate-200, html.light-theme .text-slate-300 { color: #334155; }
  html.light-theme .text-slate-400 { color: #475569; }
  html.light-theme .text-soft { color: #475569; }
  html.light-theme .text-muted { color: #64748b; }
  html.light-theme .text-dim, html.light-theme [class*="text-dim/"] { color: #94a3b8; }
  html.light-theme [class*="text-[#3b6aa0]"], html.light-theme [class*="text-[#3b5278]"] { color: #64748b; }
  html.light-theme .text-buy-neon { color: #059669; }
  html.light-theme .text-link { color: #0369a1; }
  html.light-theme .text-hold { color: #b45309; }
  html.light-theme .text-sell { color: #dc2626; }
  html.light-theme [class*="text-[#A5B4FC]"] { color: #4f46e5; }
  html.light-theme .text-ai { color: #4f46e5; }
  html.light-theme .text-info { color: #2563eb; }
  /* birincil düğme ve koyu zeminli rozetler okunur kalsın */
  html.light-theme .btn-primary, html.light-theme .btn-primary .text-white { color: #03140a; }
  html.light-theme .bg-sell.text-white, html.light-theme .bg-buy.text-white, html.light-theme .bg-link.text-white, html.light-theme .bg-info.text-white { color: #ffffff; }
  /* yarı saydam beyaz katmanlar → yarı saydam lacivert (hover dahil) */
  html.light-theme [class*=" bg-white/"], html.light-theme [class^="bg-white/"] { background-color: rgba(15,23,42,.04); }
  html.light-theme [class*="hover:bg-white/"]:hover { background-color: rgba(15,23,42,.06); }
  html.light-theme [class*="bg-black/"] { background-color: rgba(15,23,42,.05); }
  html.light-theme [class*="border-white/"] { border-color: rgba(15,23,42,.1); }
  html.light-theme [class*="hover:text-white"]:hover { color: #0f172a; }
  html.light-theme .fade-up.shadow-xl, html.light-theme [class*="shadow-[0_20px_60px"] { box-shadow: 0 20px 50px -12px rgba(15,23,42,.25); }
  html.light-theme input:-webkit-autofill { -webkit-box-shadow: 0 0 0 1000px #f1f5f9 inset; -webkit-text-fill-color: #0f172a; caret-color: #0f172a; }
  html.light-theme ::placeholder { color: #94a3b8; opacity: 1; }
  /* SVG grafikler: ızgara çizgileri ve eksen yazıları */
  html.light-theme svg [style*="stroke: rgb(20, 39, 74)"], html.light-theme svg [style*="stroke:#14274a"], html.light-theme svg [stroke="#14274a"] { stroke: #e2e8f0 !important; }
  html.light-theme svg [style*="fill: rgb(59, 82, 120)"], html.light-theme svg [style*="fill:#3b5278"], html.light-theme svg [fill="#3b5278"] { fill: #64748b !important; }
  html.light-theme svg [style*="stroke: rgb(130, 150, 184)"], html.light-theme svg [style*="stroke:#8296b8"] { stroke: #64748b !important; }
  html.light-theme svg [style*="stroke: rgb(2, 8, 23)"], html.light-theme svg [style*="stroke:#020817"] { stroke: #ffffff !important; }
  html.light-theme svg [style*="fill: rgb(11, 22, 38)"], html.light-theme svg [style*="fill:#0b1626"] { fill: #f1f5f9 !important; }
  html.light-theme .marquee-wrap { background-color: #ffffff; }
</style>
<script>
/* Tema: Koyu / Açık. <html class="light-theme"> boyamadan ÖNCE uygulanır (yanıp sönme olmasın). Varsayılan: Koyu. Tercih localStorage('coinfo-theme') içinde saklanır. */
(function () {
  var KEY = 'coinfo-theme';
  window.coinfoApplyTheme = function (t) {
    t = t === 'Açık' ? 'Açık' : 'Koyu';
    var light = t === 'Açık';
    try {
      var el = document.documentElement;
      if (el.classList.contains('light-theme') !== light) el.classList.toggle('light-theme', light);
      el.style.colorScheme = light ? 'light' : 'dark';
      var m = document.querySelector('meta[name="theme-color"]');
      if (m) m.setAttribute('content', light ? '#F8FAFC' : '#020817');
    } catch (e) { /* yoksay */ }
    try { window.localStorage.setItem(KEY, t); } catch (e) { /* depolama kapalı */ }
    return light;
  };
  var saved = 'Koyu';
  try {
    saved = window.localStorage.getItem(KEY) || (JSON.parse(window.localStorage.getItem('coinfo-settings-v1') || '{}').theme) || 'Koyu';
  } catch (e) { saved = 'Koyu'; }
  window.coinfoApplyTheme(saved);                 // eski 'Sistem' kaydı varsa Koyu'ya düşer
})();
</script>

</head>
<body>
<div id="root"><div id="boot-skel" style="min-height:100vh;background:#020817;color:#94a3b8;font:13px/1.5 ui-monospace,monospace;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:10px">
  <div style="font:600 20px/1 system-ui,sans-serif;color:#fff;letter-spacing:.02em">COINFO</div>
  <div id="boot-msg">Arayüz yükleniyor…</div>
</div></div>
<script>
/* JS çökerse siyah ekran yerine anlaşılır bir mesaj + yeniden yükleme düğmesi göster (React iskeleti çizemediyse). */
window.__coinfoFail = function (e) {
  try {
    var el = document.getElementById('boot-msg');
    if (el) el.innerHTML = 'Arayüz başlatılamadı: ' + String((e && e.message) || e).replace(/</g, '&lt;').slice(0, 200) + '<br><br><button onclick="location.reload()" style="padding:8px 16px;border-radius:8px;border:0;background:#00E676;font-weight:600;cursor:pointer">Yeniden yükle</button>';
  } catch (x) { /* yoksay */ }
};
window.addEventListener('error', function (ev) { if (document.getElementById('boot-skel')) window.__coinfoFail(ev && (ev.error || ev.message)); });
window.addEventListener('unhandledrejection', function (ev) { try { console.error('[COINFO] yakalanmamış söz hatası:', ev.reason); } catch (x) { /* yoksay */ } });
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/react/18.3.1/umd/react.production.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/react-dom/18.3.1/umd/react-dom.production.min.js"></script>
<script>
(function () {
  const h = React.createElement;
  const { useState, useEffect, useRef, useMemo, useLayoutEffect } = React;
  const LOGO = 'assets/logo.jpg';
<?= coinfo_js_config() ?>
