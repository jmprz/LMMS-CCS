# Reproducibility and preservation

This package copies an existing trusted fitted artifact; no fit, prediction, evaluation, threshold change or search occurs. final-model.joblib must hash exactly to the tuning source svm__smote.joblib. split-indices.json is copied byte-for-byte. Recorded metrics and all CV fold details are preserved.

From ml/, package an independently verified copy into a **new** destination only:

```powershell
.venv/Scripts/python.exe -m lmms_ml.final_candidate ../storage/app/risk-datasets/oop-temporal-labeled-v1.csv --schema ../storage/app/risk-datasets/oop-temporal-labeled-v1.schema.json --provenance ../storage/app/risk-datasets/oop-temporal-labeled-v1.provenance.json --baseline results/oop-temporal-baseline-v1 --imbalance results/oop-temporal-imbalance-v1 --tuning results/oop-temporal-svm-tuning-v1 --output results/<new-package-name>
```

Manifest records input/source hashes, source and packaging commits, Python/library versions, original parameters, fitted-model hashes and exact split hash. manifest.sha256 independently checks manifest bytes; manifest artifact hashes check package files. Packaging timestamp/worktree state can differ on a later copy, while copied model/split bytes and recorded metrics stay the same.

Use only the pinned trusted local environment and original hash-bound inputs. Joblib is pickle-based; never load untrusted models. The original schema remains validation-only; explicit subsequent user authorizations for experiments and this candidate are recorded separately, without rewriting old manifests. Files are immutable by convention, exclusive creation and hash verification, not a claim of filesystem/WORM protection. Never overwrite or edit a published package; create a new version for any later change.

Tests: from ml/, .venv/Scripts/python.exe -m pytest -q. Software tests use fabricated temporary fixtures only. No database connection is needed. No real observations are copied into this package; only metadata, pseudonymous-row split positions, aggregate metrics and fitted artifacts. Group identifiers remain grouping-only and never enter X. Protect model access as research data.
