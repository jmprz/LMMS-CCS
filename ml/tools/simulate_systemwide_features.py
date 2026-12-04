"""Isolated synthetic-feature experiment; no database, outcomes or inference calls."""
import sys
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
if __name__=='__main__':
    from lmms_ml.systemwide_feature_simulation import main
    raise SystemExit(main())
