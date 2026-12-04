# Prepared full-108 weighted-SVM refit — NOT TRAINED

Prepared November 7, 2026 (UTC+08). This package is an isolated experimental
procedure, not a new final model, deployment decision, extra evaluation or broader
student cohort. No training is authorized by preparing these files.

## Fixed source and candidate

- Dataset: `storage/app/risk-datasets/oop-temporal-labeled-v1.csv`, exactly 108
  genuine unique students; 37 At-Risk, 71 Not At-Risk; OOPRG_2A/2B only.
- Dataset SHA-256: `2968cb244e7ab89b38f35a1b54719d5f32cccec90373e254da8b0f397c549a92`.
- Prediction cutoff: October 15, 2026, 17:59:59 Asia/Manila. The verified mapped,
  consented posttest roster establishes the research-defined later endpoint.
- Ten-fold selection: `ml/results/oop-temporal-10fold-v1/selected-configurations.json`,
  `strategies.class_weight`: **RBF SVM, C=1, gamma=scale, class_weight=balanced,
  random_state=42, probability=False**. All remaining SVC parameters must match
  `svm-tuning/class_weight.metrics.json` exactly.
- Selection used the saved ten training-group folds, not holdout performance.
  The existing policy selects within each strategy; this is not a declaration
  that weighted SVM wins all comparisons. No new selection or tuning is planned.
- No SMOTE, random oversampling, FPROG synthetic data or added participants.

## Exact procedure, only after authorization

1. Revalidate the dataset/schema/provenance hashes, source-feature hash, temporal
   and eligibility contract, all historical result inventories and locked selection.
2. Require the recorded software versions (Python 3.13.9, NumPy 2.3.3, pandas
   2.3.3, SciPy 1.16.2, scikit-learn 1.7.2, imbalanced-learn 0.14.0,
   joblib 1.5.2, threadpoolctl 3.6.0). No dependency installation is performed.
3. Select only the same ten ordered numeric predictors. Target, posttest scores,
   risk reason, identities, grouping key, class and experiment assignment stay out
   of X. Missing measurements remain missing until fit; zeros stay legitimate zeros.
4. Construct a fresh, unfitted historical pipeline using the unchanged builder:
   `TrainingMedianImputer -> StandardScaler -> SVC`.
5. Fit this pipeline **once on all 108 rows**. Median values and scaler statistics
   are learned inside that fit, including the former 22-person holdout. Historical
   fitted statistics are not copied. Balanced class weights are recomputed from
   37/71, rather than copying weights from the earlier 32/54 training population.
   If a column is all missing, the unchanged imputer's documented behavior applies;
   the historical projection itself must still match the frozen ten-column schema.
6. Do not predict on the fitting cohort, calculate accuracy, run new CV, tune
   parameters or claim holdout performance. The earlier split is provenance only.
7. Exclusively create `outputs/refit-v1/`; never overwrite or automatically resume.
   A failure leaves a package marked `FAILED.json`, which must not be used.
8. Save the model, population positions/counts, preprocessing statistics, fixed
   configuration, limitations, approval reference, environment, git commit, source
   and artifact hashes, and manifest checksum. No raw student keys or CSV copies
   are exported. Treat the fitted model as a private research artifact.
9. Verify protected inputs remain unchanged. Do not register, copy or deploy the
   output into `oop-temporal-final-candidate-v1` or Laravel configuration.

## Safe command runnable now — validation only

From the repository root in PowerShell:

```powershell
ml/.venv/Scripts/python.exe -B ml/tools/refit_full108.py --validate-only
```

This reads and validates files; it neither fits nor creates an output package.

## Approval required before execution

Obtain an explicit recorded authorization for the **full-108 weighted-SVM refit**,
including use of the former holdout as fitting data and acknowledgment that the
new model has no independent performance estimate. Reference that actual approval
record; the flag is an operator attestation, not automatic verification of ethics
or institutional approval. Preparing this procedure is not execution approval.

Only after authorization, replace the placeholder below with its real reference:

```powershell
ml/.venv/Scripts/python.exe -B ml/tools/refit_full108.py --config ml/experiments/oop-temporal-full108-weighted-svm-v1/refit-config.json --authorize-refit --approval-reference "REPLACE_WITH_APPROVAL_REFERENCE" --acknowledge-no-independent-holdout
```

The placeholder itself is rejected. No mode defaults to training. Missing flags,
parameter drift, hash/version mismatches or an existing output path block fitting.

## Expected future outputs (none are generated during preparation)

`outputs/refit-v1/` will contain `full108-weighted-svm.joblib`, `feature-list.json`,
`fit-population.json`, `preprocessing.json`, `config.json`, `limitations.txt`,
`manifest.json`, and `manifest.sha256`. A completed manifest explicitly records
108 fitting students, 86 former training + 22 former holdout, no resampling,
zero independent holdout rows, no evaluation metrics and no deployment.

## Interpretation limits

Earlier five-/ten-fold results belong to models fitted on their training partitions.
They are **not the independent accuracy of the full-108 refit**. Reusing their
holdout now for fitting removes any holdout independence for the new artifact.
Future performance assessment requires new, genuinely untouched eligible data.
The cohort is only two OOP classes; 36/37 risk labels indicate later nonparticipation,
not failing final grades. There is no broader-subject or external validation.
The 455-row unlabeled population and the operational evidence gate do not change
this historical fit population. Do not drop its nine evidence-free historical rows
using the newer operational abstention policy: that would change the approved cohort.

Preparation tests deliberately prohibit all fit/predict/score calls. Do not run
the historical training entry points as a way of verifying this preparation.
