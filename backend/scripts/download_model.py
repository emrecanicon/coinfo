"""Modeli önceden indirir (sunucuyu açmadan). Kullanım (backend klasöründe):
    python scripts/download_model.py                 # COINFO_FINBERT_MODEL (varsayılan ProsusAI/finbert)
    python scripts/download_model.py --text "NVDA beats estimates, stock surges"
"""
import argparse
import os
import sys
import time

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from config import get_settings  # noqa: E402
from services.finbert_service import FinBertService  # noqa: E402


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--model", default=None)
    ap.add_argument("--text", default="Bitcoin surges past resistance as institutional buying accelerates")
    a = ap.parse_args()
    s = get_settings()
    svc = FinBertService(a.model or s.finbert_model, s.device, s.max_length, s.hf_cache_dir)
    t0 = time.time()
    if not svc.load():
        print("HATA:", svc.error)
        return 1
    print(f"Yüklendi ({time.time() - t0:.1f} sn) cihaz={svc.device}")
    print("Örnek:", a.text)
    print(svc.predict([a.text])[0])
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
