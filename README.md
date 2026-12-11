# COINFO – AI-Powered Crypto & Market Sentiment Dashboard

COINFO collects posts and news about crypto and stocks (Reddit, X, news feeds), scores their sentiment with **FinBERT** (an NLP model fine-tuned on financial text), and combines that score with live prices to produce transparent buy/sell signals.

> Signals are for educational purposes only and are not investment advice.

## Features
- **Financial sentiment analysis (NLP):** FinBERT (`ProsusAI/finbert`, Hugging Face Transformers + PyTorch) labels text as positive / negative / neutral with a 0–100 score; a rule-based lexicon analyzer (with Turkish negation handling) is the fallback.
- **Language-aware pipeline:** text cleaning → language detection → engine selection → batched inference.
- **Live market data:** prices and 24h change from Binance, CoinGecko, Yahoo Finance and Stooq.
- **Social & news feed:** Reddit, X and crypto news sources, analyzed in real time.
- **Signal engine:** combines sentiment and momentum into STRONG BUY … STRONG SELL with confidence, target and stop-loss levels.
- **Dashboard:** markets, signals, index, admin and settings pages (PHP + React 18 + Tailwind CSS).
- **Tested:** 35 pytest tests covering the logic, API, market signals and social feed.

## Tech stack
Python · FastAPI · Pydantic · Hugging Face Transformers · PyTorch · pandas · pytest · PHP · React · Tailwind CSS

## Run locally
```bash
cd backend
python -m venv .venv && source .venv/bin/activate   # Windows: .\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
cp .env.example .env
python scripts/download_model.py                     # downloads FinBERT (~440 MB)
uvicorn main:app --reload --port 8000                # API docs: http://localhost:8000/docs
```
Serve the project root with Apache/XAMPP and open `http://localhost/coinfo`.
Backend details: [backend/README.md](backend/README.md).

---
**Türkçe:** COINFO, kripto ve hisse senetleriyle ilgili sosyal medya paylaşımlarını ve haberleri FinBERT ile duygu analizine sokan, sonucu canlı fiyatlarla birleştirip al/sat sinyali üreten yapay zekâ destekli bir paneldir.

Author: Emre Can Gümüş · [GitHub](https://github.com/emrecanicon)
