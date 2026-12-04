# Separate OOP ten-fold experiment

Authorized 2026-11-06 after the Phase 1 fold feasibility review. This is a new
experiment, not a feature/target version change or a replacement deployment.
Historical five-fold scripts, results, final model, Laravel analytics mappings
and inference settings remain untouched. SMOTE is an experimental comparator
pending adviser approval.

From `ml/` (output must not already exist):

```powershell
.venv/Scripts/python.exe -B -m lmms_ml.temporal_tenfold ../storage/app/risk-datasets/oop-temporal-labeled-v1.csv --schema ../storage/app/risk-datasets/oop-temporal-labeled-v1.schema.json --provenance ../storage/app/risk-datasets/oop-temporal-labeled-v1.provenance.json --output results/oop-temporal-10fold-v1 --authorize-training
```

Append `--verify-only` (without authorization) to verify the saved inventory,
without fitting. This checks hashes; it does not restore files or rerun models.

The hash-bound original dataset, schema, provenance, historical implementation,
environment and 86/22 outer split are verified before creating output. Ten
StratifiedGroupKFold assignments use the saved training order, shuffle=True,
random_state=42 and the Phase 1 fold-position fingerprint. No seed search.
Assignments are saved and read back; all stages use those same ten folds.

Six baseline models (60 CV fits), 22 supported imbalance variants (220 CV fits)
and twelve SVM configurations (120 CV fits) are evaluated. Both strategy choices
are persisted and hashed before ANY new holdout prediction. Thirty additional
full-training fits evaluate the fixed holdout after that lock. SVM tuning uses
only C={0.5,1,2}, gamma={scale,auto}, balanced weighting or SMOTE. The existing
selection function and policy are reused without changes, with new ten-fold
untuned references. Accuracy and pooled OOF metrics never enter selection.

Imputation, scaling and resampling remain training-local. The historical
SMOTE-before-tree modeling pipeline includes scaling, exactly as before.
Missingness is not automatically zero. No FPROG observations are used.

Every variant records ten fold metrics, training preprocessing statistics,
resampling counts, genuine validation counts, OOF predictions, CV means and
population SD. Pooled classification metrics cover genuine training OOF rows
once each. Pooled AUC is deliberately omitted because scores from different
fitted pipelines, particularly uncalibrated SVM margins, are not one calibrated
score scale. Fold AUC remains available. No pooled metric changes selection.
OOF row positions are grouping/audit metadata and never predictors.

Root and stage manifests/integrity inventories bind artifacts and source hashes.
Exclusive creation prevents overwrite, but this is not WORM storage. Any failure
writes FAILED.json; partial output must not be used as completed evidence. No
parameter, splitter or resampling fallback is permitted.

Ten folds contain 8-9 validation students and 1-6 At-Risk cases. Three folds have
one positive case. The holdout has already been inspected and is not independent
confirmation. CV selection is not nested CV. Thirty-six of 37 risk labels reflect
nonparticipation. Retain class/intervention confounding, no external validation,
SMOTE approval status and genuine-versus-interpolated sample counts in reporting.

Tests use only software fixtures in temporary directories; those observations
must never enter research artifacts. Run `python -B -m pytest -p no:cacheprovider`.
