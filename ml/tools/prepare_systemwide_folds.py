"""File-only readiness entry point; never invokes database, Laravel or model training."""
import sys
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
if __name__=='__main__':
    from lmms_ml.systemwide_readiness import main
    raise SystemExit(main())
