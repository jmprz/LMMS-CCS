"""Local JSON stdin/stdout inference entry point; never bootstraps Laravel or a DB."""
import sys
import json
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
if __name__ == "__main__":
    try:
        from lmms_ml.inference import main
    except Exception:
        print(json.dumps({"status": "error", "code": "inference_unavailable", "message": "Local evaluation dependencies are unavailable."}))
        raise SystemExit(2)
    raise SystemExit(main())
