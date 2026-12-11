# COINFO Backend (Faz 2) — FastAPI + FinBERT

Sosyal medya paylaşımlarının finansal duygu analizini (pozitif / negatif / nötr + 0-100 skor) yapan REST API.
PHP ön yüz (`http://localhost/coinfo`, Apache :80) bu API'yi (`http://localhost:8000`, uvicorn) çağırır.

## Klasör yapısı

```
backend/
├── main.py                  # FastAPI uygulaması: CORS, router'lar, model yükleme (lifespan)
├── config.py                # Ayarlar (.env / ortam değişkenleri, COINFO_ öneki)
├── requirements.txt
├── .env.example             # kopyala → .env
├── .htaccess                # Apache'nin bu klasörü tarayıcıya açmasını engeller (.env güvenliği)
├── run.bat                  # Windows'ta sunucuyu başlatır
├── models/schemas.py        # Pydantic istek/yanıt şemaları
├── routers/
│   ├── health.py            # GET  /api/health
│   └── sentiment.py         # POST /api/sentiment/analyze · /batch · GET /models
├── services/
│   ├── finbert_service.py   # Hugging Face modelini yükler ve çıkarım yapar (torch/transformers)
│   ├── lexicon_service.py   # YEDEK: anahtar kelime analizörü (yapay zeka değil)
│   ├── sentiment_service.py # Dil → motor seçimi → ortak sonuç biçimi
│   └── text_utils.py        # Temizleme + dil tespiti
├── scripts/download_model.py
└── tests/                   # test_logic.py (çerçevesiz) · test_api.py (FastAPI TestClient)
```

## Kurulum (Windows, PowerShell)

Python 3.10–3.12 önerilir (`python --version` ile kontrol et).

```powershell
cd C:\xampp\htdocs\coinfo\backend
python -m venv .venv
.\.venv\Scripts\Activate.ps1          # "scripts devre dışı" hatası verirse: Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
python -m pip install --upgrade pip
pip install -r requirements.txt       # torch büyüktür (yüzlerce MB), sabırlı ol
copy .env.example .env
python scripts\download_model.py      # FinBERT'i indirir (~440 MB) ve örnek tahmin yazdırır
uvicorn main:app --reload --host 127.0.0.1 --port 8000
```

Hızlı açılış (model olmadan, yalnızca yedek analizör): `.env` içinde `COINFO_LOAD_MODEL_ON_STARTUP=false`.

Kontrol: tarayıcıda `http://localhost:8000/docs` (Swagger arayüzü) ve `http://localhost:8000/api/health`.

## Uç noktalar

```powershell
# Sağlık
curl.exe http://localhost:8000/api/health

# Tek analiz (PowerShell'de en kolayı)
Invoke-RestMethod -Method Post -Uri http://localhost:8000/api/sentiment/analyze -ContentType "application/json" `
  -Body '{"text":"NVDA beats estimates, data center demand surges","symbol":"NVDA"}'
```

Örnek yanıt:

```json
{
  "label": "positive", "label_tr": "POZİTİF", "score": 94, "confidence": 0.9712,
  "probabilities": {"positive": 0.9712, "negative": 0.0123, "neutral": 0.0165},
  "language": "en", "engine": "finbert", "model": "ProsusAI/finbert", "latency_ms": 41.3, "symbol": "NVDA"
}
```

`score = 50 + 50·(P(pozitif) − P(negatif))` → 0 (çok negatif) … 50 (nötr) … 100 (çok pozitif); ön yüzdeki Duygu Skoru kadranıyla aynı ölçek.
`engine` alanı sonucu hangi motorun ürettiğini söyler: `finbert`, `finbert-tr` veya `lexicon` (yedek).

## FinBERT entegrasyon planı

1. **Model seçimi.** `ProsusAI/finbert`: BERT-base'in finansal metinlerle ince ayarlanmış, İngilizce, 3 sınıflı (positive / negative / neutral) sürümü. Etiketleri koda gömmeyiz; `model.config.id2label` okunur ve `_ALIASES` tablosuyla normalize edilir (başka model takılırsa tek yer değişir).
2. **İndirme.** `scripts/download_model.py` modeli Hugging Face'ten bir kez indirir ve yerel önbelleğe koyar; sonraki açılışlar internetsiz çalışır. Önbellek yeri `COINFO_HF_CACHE_DIR` ile değiştirilir.
3. **Yükleme.** Sunucu açılırken (`lifespan`) bir kez yüklenir, bir ısınma tahmini yapılır. İstek başına model yüklenmez. Yüklenemezse sunucu yine açılır, `/api/health` → `degraded` olur ve yedek analizör devreye girer.
4. **İstek akışı.** `metin → temizleme (URL/@/$/# ) → dil tespiti → motor seçimi → tokenizer (max 256 token) → model → softmax → olasılıklar → label + score`. Endpoint'ler `def` olduğu için FastAPI bunları thread havuzunda çalıştırır; model çağrısı `Lock` ile serileştirilir. `/batch` aynı motora giden metinleri tek model çağrısında toplar (CPU/GPU için çok daha verimli).
5. **Türkçe.** ProsusAI/finbert İngilizce eğitildi; Türkçe metinde güvenilir değildir. Bu yüzden Türkçe metin FinBERT'e gönderilmez. Seçenekler: (a) `COINFO_TR_MODEL` ile Türkçe/çok dilli bir model tanımlamak, (b) Türkçe → İngilizce çeviri + FinBERT (ek gecikme), (c) kendi etiketlediğin veriyle ince ayar. Hiçbiri tanımlı değilse yedek sözlük analizörü kullanılır ve yanıtta `engine: "lexicon"` yazar. Türkçe model adaylarını kullanmadan önce etiketlerini, lisansını ve kalitesini (kendi örneklerinle) doğrula.
6. **Sonraki adımlar.** Celery + Redis kuyruğu (`/batch` mantığı işçiye taşınır), sonuçların veritabanına yazılması, Admin Paneli'ndeki "Etiketi Değiştir" düzeltmelerinin eğitim verisi olarak saklanması (human-in-the-loop), ön yüzün mock veri yerine bu API'yi çağırması.

## Güvenlik notları

- Bu klasör `htdocs` altında olduğu için `.htaccess` ile Apache'den gizlenmiştir; `.env` dosyası tarayıcıdan okunamaz. Canlı ortamda backend'i `htdocs` dışına koymak daha doğrudur.
- CORS yalnızca `localhost` / `127.0.0.1` kökenlerine açıktır (`COINFO_CORS_ORIGINS`).
- Admin uç noktaları henüz yoktur; eklendiğinde yetki kontrolü sunucuda (JWT/oturum) yapılmalıdır — ön yüzdeki rol kontrolü yalnızca arayüz içindir.

## Testler

```powershell
python tests\test_logic.py           # FastAPI/torch gerektirmez
pytest tests -q                      # uç nokta testleri (model indirmeden, yedek analizörle)
```
