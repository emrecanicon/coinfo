  /* ===== pages/hakkimizda.php — Hakkımızda: COINFO nedir, ne işe yarar, nasıl çalışır + yatırım tavsiyesi değildir uyarısı ===== */

  const ABOUT_FEATURES = [
    [IMsg, 'Sosyal medya duygu analizi', 'Reddit, Twitter/X ve haber akışlarındaki gerçek gönderiler toplanır; FinBERT yapay zekâ modeli her gönderinin pozitif, negatif ya da nötr olduğunu ve ne kadar emin olduğunu hesaplar.', 'text-link border-link/30 bg-link/10'],
    [IZap, 'Algoritmik AL / SAT / BEKLE sinyalleri', 'Sinyal; duygu skoru (%65) ile 24 saatlik fiyat hareketinin (%35) birleşiminden üretilir. Her sinyalin yanında güven oranı, hedef ve stop-loss seviyesi gösterilir.', 'text-buy-neon border-buy/30 bg-buy/10'],
    [IGlobe, 'Canlı piyasa verisi', 'Kripto ve hisse fiyatları, 24 saatlik değişim ve duygu skoru tek ekranda izlenir; takip listeni Ayarlar sayfasından kendin belirlersin.', 'text-hold border-hold/30 bg-hold/10'],
    [IShield, 'Şeffaflık', 'Hangi gönderinin hangi kaynaktan geldiği, modelin güven skoru ve verinin canlı mı yedek mi olduğu açıkça gösterilir. Sahte ya da örnek gönderi üretilmez.', 'text-[#A5B4FC] border-ai/40 bg-ai/10']
  ];

  const ABOUT_STEPS = [
    ['1', 'Topla', 'Reddit, Twitter/X ve haber RSS kaynaklarından herkese açık gönderiler belirli aralıklarla çekilir.'],
    ['2', 'Etiketle', 'Gönderilerdeki $BTC, #bitcoin, "Ethereum" gibi ifadelerden hangi varlıktan söz edildiği bulunur.'],
    ['3', 'Analiz et', 'FinBERT her gönderiyi puanlar; model çalışmazsa yedek analizör devreye girer ve bu açıkça belirtilir.'],
    ['4', 'Sinyal üret', 'Duygu skoru ile canlı fiyat birleştirilir; AL, SAT veya BEKLE karar destek çıktısı oluşur.']
  ];

  function AboutPage({ onNav }) {
    return h('div', { className: 'fade-up mx-auto max-w-[1100px]' },
      h(PageHeader, { Ico: IInfo, tone: 'border-link/30 bg-link/10 text-link', title: 'Hakkımızda', sub: 'COINFO · Biz kimiz, ne yapıyoruz?' }),

      /* Biz kimiz / COINFO nedir */
      h('section', { className: 'card px-5 py-6 sm:px-7' },
        h('p', { className: 'm-0 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, 'COINFO nedir?'),
        h('h2', { className: 'm-0 mt-2 font-heading text-[24px] font-semibold leading-snug text-white' }, 'Sosyal medyanın nabzını finansal sinyale çeviren şeffaf bir analiz platformu'),
        h('p', { className: 'm-0 mt-3 text-[14px] leading-relaxed text-slate-300' },
          'COINFO, yatırımcıların sosyal medyada ve haberlerde konuşulanları tek ekranda görebilmesi için geliştirilen bir duygu analizi ve karar destek platformudur. Kripto para ve hisse senetleri hakkındaki gönderileri yapay zekâ ile okur, genel havanın olumlu mu olumsuz mu olduğunu ölçer ve bunu canlı fiyatlarla birleştirerek AL, SAT veya BEKLE yönünde bir fikir sunar.'),
        h('p', { className: 'm-0 mt-3 text-[14px] leading-relaxed text-slate-300' },
          'Biz, bu platformu bir bitirme projesi olarak geliştiren küçük bir öğrenci ekibiyiz. Amacımız herkesin kolayca anlayabileceği, kaynağını gösteren ve abartılı vaatlerde bulunmayan bir araç ortaya koymak.')),

      /* Ne işe yarar */
      h('p', { className: 'm-0 mb-3 mt-8 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, 'Ne işe yarar?'),
      h('div', { className: 'grid grid-cols-1 gap-4 sm:grid-cols-2' },
        ABOUT_FEATURES.map(([Ico, title, text, tone]) => h('article', { key: title, className: 'card p-5' },
          h('span', { className: 'flex h-9 w-9 items-center justify-center rounded-lg border ' + tone }, h(Ico, { className: 'h-[18px] w-[18px]' })),
          h('h3', { className: 'm-0 mt-3 font-heading text-[15px] font-semibold text-white' }, title),
          h('p', { className: 'm-0 mt-1.5 text-[13px] leading-relaxed text-slate-300' }, text)))),

      /* Nasıl çalışır */
      h('p', { className: 'm-0 mb-3 mt-8 font-mono text-[10px] uppercase tracking-[0.2em] text-muted' }, 'Nasıl çalışır?'),
      h('div', { className: 'grid grid-cols-1 gap-4 md:grid-cols-4' },
        ABOUT_STEPS.map(([n, title, text]) => h('article', { key: n, className: 'card p-4' },
          h('span', { className: 'flex h-7 w-7 items-center justify-center rounded-full border border-link/30 bg-link/10 font-mono text-[12px] font-semibold text-link' }, n),
          h('h3', { className: 'm-0 mt-3 font-heading text-[14px] font-semibold text-white' }, title),
          h('p', { className: 'm-0 mt-1 text-[12.5px] leading-relaxed text-slate-300' }, text)))),

      /* Sınırlar */
      h('section', { className: 'card mt-8 px-5 py-5 sm:px-7' },
        h('h3', { className: 'm-0 font-heading text-[15px] font-semibold text-white' }, 'Bilmen gereken sınırlar'),
        h('ul', { className: 'm-0 mt-3 list-disc space-y-1.5 pl-5 text-[13px] leading-relaxed text-slate-300' },
          h('li', null, 'Twitter/X için ücretsiz resmî bir API yoktur; bu kaynak zaman zaman yedek yöntemlerle çalışır ve kesintili olabilir.'),
          h('li', null, 'Hisse senedi fiyatları gecikmeli olabilir; kripto fiyatları ilgili borsa ve veri sağlayıcılarından gelir.'),
          h('li', null, 'FinBERT İngilizce metinlerde en iyi sonucu verir; kısa ya da ironik gönderilerde yanılabilir. Düşük güvenli sonuçlar bu yüzden işaretlenir.'),
          h('li', null, 'Duygu analizi geçmişi açıklar; fiyatın gelecekte ne yapacağını bilemez.'))),

      /* Uyarı */
      h('section', { role: 'note', className: 'mt-6 flex gap-3 rounded-2xl border border-hold/40 bg-hold/10 px-5 py-5 sm:px-7' },
        h('span', { className: 'mt-0.5 shrink-0 text-hold' }, h(IAlert, { className: 'h-5 w-5' })),
        h('div', null,
          h('h3', { className: 'm-0 font-heading text-[16px] font-semibold text-hold' }, 'Yatırım tavsiyesi değildir'),
          h('p', { className: 'm-0 mt-2 text-[13px] leading-relaxed text-slate-200' },
            'COINFO\'da yer alan skorlar, sinyaller, hedef ve stop-loss seviyeleri yalnızca bilgilendirme ve karar destek amaçlıdır; yatırım danışmanlığı, alım-satım önerisi veya getiri vaadi değildir. Sinyaller otomatik olarak üretilir ve hatalı olabilir. Geçmiş performans gelecekteki sonuçların garantisi değildir.'),
          h('p', { className: 'm-0 mt-2 text-[13px] leading-relaxed text-slate-200' },
            'Kripto paralar ve hisse senetleri yüksek risk taşır; yatırdığın sermayenin tamamını kaybedebilirsin. Karar vermeden önce kendi araştırmanı yap, gerekirse yetkili bir yatırım danışmanına başvur ve yalnızca kaybetmeyi göze alabileceğin tutarla işlem yap.'))),

      h('div', { className: 'mt-6 text-center' },
        h('button', { type: 'button', onClick: () => onNav('dashboard'), className: 'btn-primary inline-flex h-10 items-center rounded-lg px-5 font-heading text-[13px] font-semibold text-black transition-opacity hover:opacity-90' }, 'Dashboard\'a dön')));
  }
