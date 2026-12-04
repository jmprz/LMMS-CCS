# Bounded training-only SVM tuning v1

Authorized on 2026-10-21 by the user's “Run Bounded Training-Only Hyperparameter
Tuning for Selected SVM Imbalance Candidates” request. No frozen research files,
datasets, labels, official-grade gates or prior experiment results are changed.

From `ml/`:

```powershell
.venv/Scripts/python.exe -m lmms_ml.temporal_svm_tuning ../storage/app/risk-datasets/oop-temporal-labeled-v1.csv --schema ../storage/app/risk-datasets/oop-temporal-labeled-v1.schema.json --provenance ../storage/app/risk-datasets/oop-temporal-labeled-v1.provenance.json --baseline results/oop-temporal-baseline-v1 --imbalance results/oop-temporal-imbalance-v1 --output results/oop-temporal-svm-tuning-v1 --authorize-training
```

Output must be a new directory. The existing data/schema/provenance hashes and
all baseline/imbalance artifacts are verified before search. Recorded source
definitions and installed library versions must match the reference experiments.
The exact saved holdout and five CV folds are read, not regenerated.

## Predeclared bounded comparison

Only SVM + balanced class weights and SVM + SMOTE are searched. Each strategy
uses six configurations: C={0.5,1,2} x gamma={scale,auto}. Kernel stays RBF;
every other SVC parameter remains identical to that strategy's untuned version.
SMOTE stays k_neighbors=5, sampling_strategy=auto, random_state=42.
The ten baseline predictors and existing fold-local median imputation/scaling
are unchanged. SMOTE is inside the fit-only imbalanced-learn pipeline.
Class weighting uses no resampling. Zero is never treated as missing.

There are 60 training-fold fits, then two final training-partition fits. No
additional kernel/seed/threshold/feature/SMOTE-neighbor search is performed.
The two untuned C=1,gamma=scale CV entries must reproduce imbalance-v1 exactly.

## Selection policy, fixed before search

1. Retain candidates whose mean training-CV specificity is no more than 0.05
   below the same strategy's untuned mean. This limits the specificity trade-off.
2. In order, retain candidates within 0.02 of the current best CV mean recall,
   F1, balanced accuracy, ROC-AUC and specificity.
3. For practical ties, retain candidates within 0.02 of the lowest population SD
   of recall, then F1, then balanced accuracy.
4. Remaining ties prefer smaller C (stronger regularization), then the original
   gamma=scale. Accuracy never participates in selection.

These numeric bands are predeclared experiment conventions, not established
clinical/institutional boundaries or a target-policy change. Five-fold SD is
descriptive, not a confidence interval. The full selection trace is exported.

The search function receives only training rows and training labels. Historical
holdout metrics are projected out of the reference supplied to selection. Both
strategy choices and their hash are saved before either final fit/evaluation.
Each chosen pipeline fits all 86 training observations, with any fit-only SMOTE,
then evaluates exactly once on the original 22 real holdout rows. No result can
trigger another search or refit with different parameters in this run.

## Outputs and interpretation

Outputs include every configuration's fold metrics/preprocessing/effective counts,
CV means and population SDs for all seven metrics, predeclared selection policy,
locked choices, two final local models, comparison/confusion matrices, manifests,
input/source/model hashes, exact split bytes, validation and limitations. The final
human report separates CV selection from one-time selected-candidate holdout use.

The holdout has already been inspected in previous experiments; reuse is not
fresh independent confirmation. CV performance after choosing among configurations
can be optimistic and is not nested-CV performance. There are only five holdout
at-risk cases. Of 37 risk labels, 36 are nonparticipation and only one is below-70
performance. Do not claim established prediction of failing grades.

No final thesis model, deployment, additional synthetic augmentation or full-cohort
refit is selected automatically. This module never connects to the database.
