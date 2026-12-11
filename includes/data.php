  /* ===== includes/data.php — 12 varlık (ASSETS: fiyat/duygu için yedek mock değerler), sinyal/etiket tabloları. Sahte gönderi üreticisi YOKTUR: gönderiler yalnızca backend'den (Reddit/X → FinBERT) gelir ===== */

  /* ================= Mock veri ================= */
  /* Tek veri kaynağı: 12 varlık (Piyasalar, Endeks, Sinyaller ve Dashboard ortak kullanır) */
const sigOf = (sc) => (sc >= 80 ? 'Güçlü AL' : sc >= 65 ? 'AL' : sc >= 40 ? 'NÖTR' : sc >= 20 ? 'SAT' : 'Güçlü SAT');

  const HZ = { BTC: '4S', ETH: '6S', SOL: '2S', TSLA: '1G', NVDA: '1G' };

  function A(sym, name, price, chg, score, delta, msgs, volChg, extra) {
    const posP = Math.round(score * 0.9), negP = Math.round((100 - posP) * 0.48);
    const pos = Math.round((msgs * posP) / 100), neg = Math.round((msgs * negP) / 100);
    return Object.assign({
      sym, name, price, chg, score, delta, msgs, volChg, signal: sigOf(score),
      conf: Math.min(92, Math.round(52 + Math.abs(score - 50) * 0.9)),
      vol: msgs >= 9000 ? 'Yüksek' : msgs >= 5000 ? 'Orta' : 'Düşük', horizon: HZ[sym] || '4S',
      pos, neg, neu: msgs - pos - neg
    }, extra || {});
  }

  const ASSETS = [
    A('DOGE', 'Dogecoin', 0.14, 12.1, 88, 14, 11200, 94),
    A('NVDA', 'NVIDIA', 1124, 7.1, 82, 9, 9200, 38, { conf: 84 }),
    A('XRP', 'XRP', 0.62, 8.4, 78, 8, 6300, 55),
    A('BTC', 'Bitcoin', 72450, 4.2, 74, 6, 14832, 22, { conf: 87, pos: 9937, neg: 2373, neu: 2522 }),
    A('ETH', 'Ethereum', 3820, 2.8, 68, 4, 7600, 11),
    A('LINK', 'Chainlink', 18.4, 3.2, 65, 3, 4200, 18),
    A('BNB', 'Binance Coin', 412, 1.9, 61, 1, 3900, 9),
    A('TSLA', 'Tesla', 248.5, 0.6, 52, -2, 6700, 5, { diverge: true }),
    A('AAPL', 'Apple', 198.2, -0.3, 45, -3, 3100, -4),
    A('DOT', 'Polkadot', 8.92, 0.4, 48, -1, 2800, 2),
    A('AVAX', 'Avalanche', 38.5, -2.1, 38, -5, 2600, -7),
    A('SOL', 'Solana', 186, -1.4, 34, -7, 5400, -12)
  ];

  /* Varlık türü: hisse mi kripto mu (filtreler için) */
  const STOCKS = ['NVDA', 'TSLA', 'AAPL'];

  const kindOf = (sym) => (STOCKS.includes(sym) ? 'Hisse' : 'Kripto');

  const tabAssets = (watch, sym) => ASSETS.filter((a) => watch.includes(a.sym) || a.sym === sym);

  const SIGNAL = {
    'Güçlü AL': { word: 'AL', sub: 'GÜÇLÜ ALIM SİNYALİ', text: 'text-buy-neon', ring: 'border-buy/50 bg-buy/10', card: 'border-buy/30 from-buy/[0.14] to-buy/[0.03]', Ico: ITrendUp },
    'AL': { word: 'AL', sub: 'ALIM SİNYALİ', text: 'text-buy-neon', ring: 'border-buy/50 bg-buy/10', card: 'border-buy/30 from-buy/[0.10] to-buy/[0.02]', Ico: ITrendUp },
    'NÖTR': { word: 'BEKLE', sub: 'NÖTR SİNYAL', text: 'text-hold', ring: 'border-hold/50 bg-hold/10', card: 'border-hold/30 from-hold/[0.10] to-hold/[0.02]', Ico: IMinus },
    'SAT': { word: 'SAT', sub: 'SATIŞ SİNYALİ', text: 'text-sell', ring: 'border-sell/50 bg-sell/10', card: 'border-sell/30 from-sell/[0.12] to-sell/[0.02]', Ico: ITrendDown },
    'Güçlü SAT': { word: 'SAT', sub: 'GÜÇLÜ SATIŞ SİNYALİ', text: 'text-sell', ring: 'border-sell/50 bg-sell/10', card: 'border-sell/30 from-sell/[0.16] to-sell/[0.03]', Ico: ITrendDown }
  };

  const LABEL = {
    'POZİTİF': 'border-buy/40 bg-buy/10 text-buy-neon',
    'NEGATİF': 'border-sell/40 bg-sell/10 text-sell',
    'NÖTR': 'border-hold/40 bg-hold/10 text-hold'
  };

