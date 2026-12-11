"""Canlı sağlayıcıları KENDİ makinende doğrula:  python -m scripts.check_market   (backend klasöründe)"""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
from services import market_providers as mp  # noqa: E402
from services.assets import TRACKED  # noqa: E402

for name, fn, kind in (("binance", mp.binance, "crypto"), ("coingecko", mp.coingecko, "crypto"), ("yahoo", mp.yahoo, "stock"), ("stooq", mp.stooq, "stock")):
    try:
        r = fn([a for a in TRACKED if a.kind == kind], mp.http_get)
        print(f"[{'OK' if r else 'BOŞ'}] {name}: {len(r)} sembol", {k: (round(v['price'], 2), round(v['change_pct'], 2)) for k, v in list(r.items())[:3]})
    except Exception as e:  # noqa: BLE001
        print(f"[HATA] {name}: {type(e).__name__}: {e}")
