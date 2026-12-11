"""Canlı duygu akışı: /api/sentiment/* uç noktalarından geçen, sembolü belli analiz sonuçlarını kayan pencerede tutar.
Sinyal motoru bu havuzdan sembol başına ortalama FinBERT skorunu okur (ileride Twitter/Reddit toplayıcıları da buraya yazacak)."""
import threading
import time
from collections import defaultdict, deque
from typing import Callable, Deque, Dict, Optional, Tuple


class SentimentFeed:
    def __init__(self, window: float = 900.0, max_items: int = 120, clock: Callable[[], float] = time.time):
        self.window, self.clock = window, clock
        self._d: Dict[str, Deque[Tuple[float, int, str]]] = defaultdict(lambda: deque(maxlen=max_items))
        self._lock = threading.Lock()

    def record(self, symbol: Optional[str], score: int, engine: str = "") -> None:
        if not symbol:
            return
        with self._lock:
            self._d[symbol.upper()].append((self.clock(), int(score), engine))

    def get(self, symbol: str) -> Optional[dict]:
        """Son `window` sn içindeki kayıtların zamanla ağırlıklandırılmış (yeni = ağır) ortalaması; yoksa None."""
        now = self.clock()
        with self._lock:
            rows = [r for r in self._d.get(symbol.upper(), ()) if now - r[0] <= self.window]
        if not rows:
            return None
        ws = [1.0 - 0.5 * (now - t) / self.window for t, _, _ in rows]          # 1.0 (şimdi) … 0.5 (pencere sonu)
        score = sum(w * s for w, (_, s, _) in zip(ws, rows)) / sum(ws)
        fb = sum(1 for _, _, e in rows if e and e != "lexicon")
        return {"score": round(score, 1), "n": len(rows), "age_s": round(now - rows[-1][0], 1),
                "engine": "finbert" if fb == len(rows) else "lexicon" if fb == 0 else "mixed"}

    def snapshot(self) -> Dict[str, dict]:
        with self._lock:
            keys = list(self._d)
        return {k: v for k in keys if (v := self.get(k))}
