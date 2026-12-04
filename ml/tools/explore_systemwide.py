"""File-only unsupervised experiment entry point; never invokes Laravel or risk inference."""
import sys
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
if __name__=='__main__':
    from lmms_ml.systemwide_unsupervised import main
    raise SystemExit(main())
