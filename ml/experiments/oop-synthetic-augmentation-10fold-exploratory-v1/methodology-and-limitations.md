# Synthetic training augmentation: method and limitations

This is supervised experimentation on the approved 108-person OOP cohort, using
only its 86 development students. It is NOT supervised training on 455 students.
The 455-row simulation is neither read nor used. No official outcomes are created.

Seed 42; exact saved ten grouped folds; six unchanged untuned baseline algorithms.
No parameter, seed, decision-threshold or augmentation-rate search. All three arms
are reported, with no automatic winner. No model is refitted on all students,
saved for deployment, or evaluated against the historical 22-person holdout.

For each fold, median imputation and StandardScaler are fitted only to genuine
training rows. Missing values stay NULL in original files. Training-all-missing
columns follow the unchanged historical drop-with-warning rule and are recorded.
The scaler is never refitted after augmentation. LR/SVM/KNN use its transformed
vectors; decision tree/random forest/gradient boosting retain original imputed
units, exactly as the historical no-augmentation baseline. Preprocessing statistics
are identical across arms. Shared preprocessing is cached, not fitted on validation.

All synthetic donors are at_risk training students. Five nearest same-class neighbors
are found in genuinely fitted standardized feature space, excluding self explicitly.
Draw base and neighbor uniformly, lambda uniformly in [0,1), seed 42 independently
per fold. Interpolate original imputed units x_a + lambda*(x_b-x_a). This is custom,
audited SMOTE-style generation, not a claim of bit-identical imbalanced-learn SMOTE.
Larger targets a 1:1 training-class ratio; modest targets 0.8:1, rounded down.
Generate the larger pool once; modest takes its prefix. The same vectors are used
for every algorithm, so algorithm results are not confounded by different draws.
Synthetic values inherit the donors' class as an experimental label-preservation
assumption. They have no verified outcome and do not represent additional students.
Real data and labels are not overwritten. Convex interpolation may create fractional
counts and educationally impossible combinations. No claim of real LMS activity,
recovered missing observations or valid raw-event simulation is made. No field-level
rounding or clipping is applied to force plausibility. SMOTE remains experimental,
not automatically approved for the final research methodology.

Only genuine validation records are scored, once per fold per arm/model. At_risk is
positive (1); confusion matrices are [[TN,FP],[FN,TP]]. Accuracy=(TP+TN)/N;
precision=TP/(TP+FP); recall=TP/(TP+FN); specificity=TN/(TN+FP);
F1=2*precision*recall/(precision+recall); BA=(recall+specificity)/2.
Undefined precision/recall/F1 use the historical zero_division=0 convention.
ROC-AUC uses positive-class probabilities or uncalibrated SVM decision margins.
All seven per-fold metrics, their arithmetic means and population SD (ddof=0) are
reported. Pooled OOF confusion matrices/classification metrics cover 86 genuine
students, not 108, and are distinct from fold means. Pooled ROC-AUC remains NULL
across separately fitted score scales; never replace unavailable metrics with zero.

The 108 students have 37 at_risk/71 not_at_risk labels; development has 32/54.
36/37 at_risk outcomes mean verified later nonparticipation, only one below-70
performance. This endpoint is not validated prediction of institutional failing grades.
Only two OOP classes; no external/system-wide validation or causal claims. Tiny
8-9-person validation folds and singleton-positive folds make recall unstable.
Ten folds overlap in training students; fold SD is not a confidence interval or a
statistical significance test. Multiple comparisons increase optimism. No formal
test, winner claim or holdout-based selection is performed. Historical holdout was
previously inspected and cannot become independent confirmation in future work.

Donor row positions are restricted pseudonymous linkage metadata, never predictors.
Keep this package private; genuine OOF labels and predictions remain research data.
Integrity files bind every output and all prior protected inputs. Reproduce only
into a new isolated directory in the exact recorded environment.
