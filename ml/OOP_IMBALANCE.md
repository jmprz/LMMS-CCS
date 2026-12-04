# Controlled genuine OOP imbalance comparison

Authorized by the user's 2026-10-21 “Run Controlled Imbalance Strategy Comparison”
request. This is a file-only comparison of the already reviewed research-observed
temporal target. Official-grade training gates, frozen v5 definitions, baseline
results and dataset companions remain unchanged.

From `ml/`:

```powershell
.venv/Scripts/python.exe -m lmms_ml.temporal_imbalance ../storage/app/risk-datasets/oop-temporal-labeled-v1.csv --schema ../storage/app/risk-datasets/oop-temporal-labeled-v1.schema.json --provenance ../storage/app/risk-datasets/oop-temporal-labeled-v1.provenance.json --baseline results/oop-temporal-baseline-v1 --output results/oop-temporal-imbalance-v1 --authorize-training
```

The output directory must be new. Inputs are pinned to the existing dataset,
schema/provenance and saved baseline split hashes. Baseline artifact hashes,
recorded implementation hashes, installed library versions, predictor order,
target/group counts, and original seed are checked before fitting.

The runner reads **both holdout and five CV folds** directly from the original
`split-indices.json`; it never calls a splitter. All positions and group boundaries
are validated. Output split bytes are identical to the original. The none variants
must reproduce original holdout/CV/preprocessing results exactly, otherwise the
run stops and is marked failed. No seed or parameter search occurs.

There are 22 valid variants: all six models with none, RandomOverSampler and
SMOTE, plus native balanced class weights for Logistic Regression, Decision Tree,
Random Forest and SVM. Gradient Boosting and KNN class weighting is explicitly
unsupported and is not fitted. Model parameters are checked against the original
baseline, allowing only the requested class_weight change.

The same ten baseline scalar predictors enter every pipeline. The existing
training-fold median imputation preserves genuine zeros. The existing approved
pipeline applies StandardScaler to LR/SVM/KNN and to **all SMOTE pipelines**,
including trees, before Euclidean-neighbor interpolation. Other tree variants
remain unscaled. This existing SMOTE exception is explicitly reported.
SMOTE uses random_state=42, k_neighbors=5, sampling_strategy='auto', with no
automatic neighbor reduction. Preflight checks every training partition.

Imbalanced-learn pipelines resample only during fit. Every CV fit has its own
imputer/scaler/sampler. CV validation and the 22-row holdout contain only the
original real rows. Model files fit on the original 86 training rows plus any
training-only duplicated/interpolated points, never on the full cohort.
Synthetic FPROG files are never loaded. SMOTE interpolations are not real students.

Outputs contain all seven holdout/CV metrics, population CV standard deviations,
confusion matrices, class-weight/resampling configuration and effective counts,
paired deltas against each model's none baseline, per-fold preprocessing, source
and model hashes, library versions and exact reused split positions. No direct
student identifiers or row-level predictions are printed. Split positions are
research metadata associated with a hash-bound pseudonymous input.

Interpret results as exploratory evidence about this small, two-class combined
endpoint: 36 of 37 risk labels are nonparticipation. Repeated holdout inspection
is not independent confirmation. No automatic final selection, threshold tuning,
hyperparameter search, external synthetic augmentation or deployment is authorized
by this runner. Keep any next methodological decision confined to training CV
and separately reviewed. Never use these results to claim established low-grade
prediction performance.
