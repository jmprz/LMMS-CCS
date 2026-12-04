"""Isolated full-108 preparation/execution entry point. No Laravel or database access."""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

if __name__ == '__main__':
    from lmms_ml.full108_refit import main
    raise SystemExit(main())
