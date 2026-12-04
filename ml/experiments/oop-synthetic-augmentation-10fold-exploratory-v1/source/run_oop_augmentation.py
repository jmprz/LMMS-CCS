"""Explicitly authorized isolated OOP augmentation experiment."""
import sys
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
if __name__=='__main__':
    from lmms_ml.oop_augmentation import main
    main()
