@echo off
REM COINFO backend başlatıcı (Windows). Çift tıkla veya cmd'den çalıştır.
cd /d "%~dp0"
if not exist .venv\Scripts\python.exe (
  echo [HATA] .venv bulunamadi. Once README.md'deki kurulum adimlarini uygula.
  pause
  exit /b 1
)
.venv\Scripts\python.exe -m uvicorn main:app --reload --host 127.0.0.1 --port 8000
