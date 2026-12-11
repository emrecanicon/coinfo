  /* ===== includes/helpers.php — Biçimlendirme (usd, pct, trNum...), skor renkleri ve seeded RNG ile grafik serisi üretimi ===== */

  /* ================= Yardımcılar ================= */
const usd = (v) => '$' + (v >= 1000 ? Math.round(v).toLocaleString('en-US') : v >= 100 ? v.toFixed(1) : v.toFixed(2));

  const axisUsd = (v) => (v >= 10000 ? '$' + (v / 1000).toFixed(1) + 'k' : v >= 1000 ? '$' + Math.round(v).toLocaleString('en-US') : v >= 100 ? '$' + v.toFixed(1) : '$' + v.toFixed(2));

  const pct = (v) => (v >= 0 ? '+' : '') + v.toFixed(1) + '%';

  const trNum = (n) => n.toLocaleString('tr-TR');

  const scoreWord = (s) => (s < 20 ? 'ÇOK NEGATİF' : s < 40 ? 'NEGATİF' : s < 60 ? 'NÖTR' : s < 80 ? 'POZİTİF' : 'ÇOK POZİTİF');

  const scoreColor = (s) => (s < 20 ? '#EF4444' : s < 40 ? '#F97316' : s < 60 ? '#F59E0B' : s < 80 ? '#84CC16' : '#10B981');

  function rng(seedStr) {
    let a = 0;
    for (let i = 0; i < seedStr.length; i++) a = (a * 31 + seedStr.charCodeAt(i)) | 0;
    return function () {
      a |= 0; a = (a + 0x6D2B79F5) | 0;
      let t = Math.imul(a ^ (a >>> 15), 1 | a);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  const RANGES = {
    '1S': { N: 61, step: 1, every: [10, 20], f: 0.15, vol: 0.0012, mag: 3 },
    '4S': { N: 49, step: 5, every: [8, 16], f: 0.3, vol: 0.003, mag: 6 },
    '1G': { N: 25, step: 60, every: [2, 4], f: 1, vol: 0.008, mag: 12 },
    '1H': { N: 29, step: 360, every: [4, 8], f: 2.2, vol: 0.02, mag: 18 },
    '1A': { N: 31, step: 1440, every: [5, 10], f: 4, vol: 0.05, mag: 24 }
  };

  function smooth(arr, n) {
    for (let k = 0; k < n; k++) {
      const c = arr.slice();
      for (let i = 1; i < arr.length - 1; i++) arr[i] = (c[i - 1] + c[i] * 2 + c[i + 1]) / 4;
    }
    return arr;
  }

  // Fiyat + FinBERT duygu skoru zaman serisi (Faz 2'de /assets/{sym}/series endpoint'inden gelecek)
function genSeries(a, range) {
    const R = RANGES[range], N = R.N, rnd = rng(a.sym + range);
    const walk = (amp) => {
      const w = [0];
      for (let i = 1; i < N; i++) w.push(w[i - 1] + (rnd() - 0.5) * 2);
      smooth(w, 2);
      const end = w[N - 1];
      let mx = 0;
      const br = w.map((v, i) => { const x = v - (end * i) / (N - 1); mx = Math.max(mx, Math.abs(x)); return x; });
      return br.map((x) => (x / (mx || 1)) * amp);
    };
    const end = a.price, start = end / (1 + (a.chg * R.f) / 100);
    const pb = walk(R.vol * end);
    const sb = walk(7);
    const dir = a.diverge ? -1 : 1;
    const s0 = a.score - dir * Math.sign(a.chg || 1) * R.mag;
    const pts = [];
    for (let i = 0; i < N; i++) {
      const t = i / (N - 1);
      pts.push({
        price: start + (end - start) * t + pb[i],
        sent: Math.max(3, Math.min(97, s0 + (a.score - s0) * t + sb[i]))
      });
    }
    return pts;
  }

  function xLabel(range, i, N, t0) {
    const R = RANGES[range], back = N - 1 - i;
    if (back === 0) return 'Şimdi';
    if (range === '1H') return back % 4 === 0 ? '-' + back / 4 + 'g' : '-' + back * 6 + 'sa';
    if (range === '1A') return '-' + back + 'g';
    const d = new Date(t0 - back * R.step * 60000);
    const hh = String(d.getHours()).padStart(2, '0');
    return range === '1G' ? hh : hh + ':' + String(d.getMinutes()).padStart(2, '0');
  }

  const initialsOf = (name) => name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0].toUpperCase()).join('') || '?';

  /* ================= Canlı sosyal medya akışı ================= */
function ageText(ts, now) {
    const s = Math.max(0, Math.round((now - ts) / 1000));
    if (s < 45) return 'şimdi';
    if (s < 3600) return Math.max(1, Math.round(s / 60)) + ' dk';
    return Math.round(s / 3600) + ' sa';
  }

  const sigName = (s) => (s === 'NÖTR' ? 'BEKLE' : s.endsWith('AL') ? 'AL' : 'SAT');

  const scoreLabel = (s) => (s >= 80 ? 'Çok Pozitif' : s >= 60 ? 'Pozitif' : s >= 40 ? 'Nötr' : s >= 20 ? 'Negatif' : 'Çok Negatif');

  const fmtK = (n) => (n / 1000).toFixed(1) + 'K';

  const signed = (v) => (v >= 0 ? '+' : '') + v;

  function bridgeSeries(seed, N, start, end, amp) {
    const rnd = rng(seed), w = [0];
    for (let i = 1; i < N; i++) w.push(w[i - 1] + (rnd() - 0.5) * 2);
    smooth(w, 2);
    const last = w[N - 1];
    let mx = 0;
    const br = w.map((v, i) => { const x = v - (last * i) / (N - 1); mx = Math.max(mx, Math.abs(x)); return x; });
    return br.map((x, i) => Math.max(2, Math.min(98, start + ((end - start) * i) / (N - 1) + (x / (mx || 1)) * amp)));
  }

  const fmtRet = (r) => (r >= 0 ? '+' : '') + (Math.abs(r - Math.round(r)) < 0.05 ? String(Math.round(r)) : r.toFixed(1)) + '%';

