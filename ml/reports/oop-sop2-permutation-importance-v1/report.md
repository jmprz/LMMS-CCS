# SOP 2: completed cross-validated permutation analysis

## Scope and reconstruction gate

Exactly 30 reconstruction fits: three fixed candidates × ten saved grouped folds. The 108-person genuine historical cohort has 37 At-Risk/71 Not At-Risk labels; only its 86 development students (32/54) enter these fits and scores. The 22 historical holdout students are excluded from fitting, scoring, correlation estimation and feature selection. Every validation row is genuine; all original NULLs and zeros remain unchanged in source records.

All 30 unpermuted validation label predictions, decision scores (absolute tolerance 1e-12), confusion matrices, seven metrics and recorded preprocessing/imbalance metadata reproduced their corresponding frozen results. No discrepancy was tolerated before importance. reconstruction-validation.json retains the per-fold checks and aggregate metrics only.

## Exact candidates and status

| Candidate | C / gamma | Training treatment | Status |
|---|---|---|---|
| svm_random_over | 1 / scale | random_over | provisional recall-first; not an approved overall final model |
| svm_selected_smote | 2 / scale | smote | selected within SMOTE search; provisional globally; SMOTE final-methodology approval pending |
| svm_selected_weighted | 1 / scale | class_weight | selected within weighted search; non-resampling comparator; not an approved overall final model |

All use RBF SVC with the exact recorded remaining hyperparameters. svm_selected_weighted uses balanced class weights; the other two use class_weight=None. SMOTE retains k_neighbors=5; ROS and SMOTE use sampling_strategy=auto and seed 42. TrainingMedianImputer and StandardScaler fit only genuine training-fold rows; sampling occurs afterward, during fit only. No kernel/parameter/threshold search, synthetic FPROG/system-wide data, full-cohort fit or deployed-model replacement.

## Main contribution tables

| Predictor | svm_random_over | svm_selected_smote | svm_selected_weighted |
|---|---|---|---|
| quiz_avg | #5: +2.21 ± 4.82 | #8: +0.00 ± 0.00 | #4: +0.68 ± 2.02 |
| quiz_attempt_count | #2: +7.91 ± 21.46 | #2: +7.91 ± 21.46 | #2: +7.91 ± 21.46 |
| task_avg | #3: +5.59 ± 7.06 | #3: +2.41 ± 3.95 | #3: +5.02 ± 7.26 |
| submission_rate | #10: -0.43 ± 0.89 | #9: -0.26 ± 0.78 | #9: -0.43 ± 0.89 |
| late_submission_count | #1: +10.08 ± 17.30 | #1: +14.68 ± 19.93 | #1: +13.53 ± 18.36 |
| materials_accessed | #9: +0.40 ± 8.98 | #7: +0.73 ± 8.05 | #10: -1.80 ± 5.40 |
| material_session_count | #6: +1.18 ± 10.74 | #10: -1.75 ± 5.25 | #6: +0.43 ± 1.28 |
| reading_total_seconds | #8: +0.65 ± 1.95 | #5: +0.97 ± 2.93 | #7: -0.33 ± 0.97 |
| reading_avg_seconds | #7: +0.70 ± 2.10 | #4: +1.02 ± 3.08 | #7: -0.33 ± 0.97 |
| activity_count | #4: +2.63 ± 9.06 | #6: +0.87 ± 1.82 | #5: +0.55 ± 1.65 |

| Predictor | svm_random_over | svm_selected_smote | svm_selected_weighted |
|---|---|---|---|
| quiz_avg | #9: -0.54 ± 2.88 | #8: -0.50 ± 1.32 | #8: +0.21 ± 0.40 |
| quiz_attempt_count | #2: +7.48 ± 12.07 | #2: +6.87 ± 11.65 | #2: +7.68 ± 12.61 |
| task_avg | #3: +1.38 ± 2.84 | #5: +0.70 ± 2.03 | #4: +1.57 ± 2.77 |
| submission_rate | #8: +0.30 ± 0.62 | #7: +0.19 ± 0.56 | #7: +0.30 ± 0.62 |
| late_submission_count | #1: +7.94 ± 8.84 | #1: +10.12 ± 11.60 | #1: +9.91 ± 9.70 |
| materials_accessed | #10: -1.23 ± 9.46 | #10: -1.85 ± 9.11 | #10: -1.93 ± 8.77 |
| material_session_count | #7: +0.38 ± 5.84 | #9: -1.47 ± 3.31 | #9: -0.09 ± 0.23 |
| reading_total_seconds | #6: +0.65 ± 2.22 | #4: +0.80 ± 1.89 | #5: +0.96 ± 2.22 |
| reading_avg_seconds | #5: +0.66 ± 1.97 | #3: +1.03 ± 2.16 | #6: +0.85 ± 1.99 |
| activity_count | #4: +1.15 ± 4.26 | #6: +0.27 ± 0.80 | #3: +1.60 ± 2.22 |

The Chapter 4 file additionally includes F1 and factual interpretation. importance-summary.json contains all seven scorers: primary recall; secondary F1/BA; precision/specificity safeguards; supporting ROC-AUC/accuracy. Rankings are model- and metric-specific. Differences between model rankings do not establish that one configuration is final.

- svm_random_over, recall_sensitivity: late_submission_count has the largest observed mean signed drop (+10.08 percentage points; fold SD 17.30; positive in 4/10 folds).
- svm_random_over, balanced_accuracy: late_submission_count has the largest observed mean signed drop (+7.94 percentage points; fold SD 8.84; positive in 7/10 folds).
- svm_random_over, f1: quiz_attempt_count has the largest observed mean signed drop (+5.28 percentage points; fold SD 8.49; positive in 6/10 folds).
- svm_selected_smote, recall_sensitivity: late_submission_count has the largest observed mean signed drop (+14.68 percentage points; fold SD 19.93; positive in 5/10 folds).
- svm_selected_smote, balanced_accuracy: late_submission_count has the largest observed mean signed drop (+10.12 percentage points; fold SD 11.60; positive in 8/10 folds).
- svm_selected_smote, f1: late_submission_count has the largest observed mean signed drop (+7.02 percentage points; fold SD 11.81; positive in 7/10 folds).
- svm_selected_weighted, recall_sensitivity: late_submission_count has the largest observed mean signed drop (+13.53 percentage points; fold SD 18.36; positive in 5/10 folds).
- svm_selected_weighted, balanced_accuracy: late_submission_count has the largest observed mean signed drop (+9.91 percentage points; fold SD 9.70; positive in 8/10 folds).
- svm_selected_weighted, f1: late_submission_count has the largest observed mean signed drop (+6.73 percentage points; fold SD 9.41; positive in 7/10 folds).

## Permutation procedure and uncertainty

For each fold/predictor, 100 fixed permutations shuffle that raw validation column, including NULL placement. All other columns and validation labels stay fixed. Candidate models share identical validation-local permutation orders from a seed-42 SHA-256 fold/feature substream; permutation-plan.json records those orders and seeds. Perturbed rows are temporary evaluation fixtures, not new observed student measurements. The already fitted full pipeline transforms each copy; fitting, preprocessing refits and resampling methods are guarded against invocation during scoring. No genuine validation or holdout student is a sampler donor.

Scoring batches repeat copies for efficiency but every record remains within its genuine original validation fold. Vectorized scoring uses the original metric definitions and is cross-checked against sklearn on actual perturbed validation subsets. Original SVC predictions/decision scores are used, not calibrated probabilities. The historical zero_division=0 policy for precision/recall/F1 is retained; all ten validation folds contain both classes.

Importance = baseline metric minus perturbed metric. Each fold reports the repeat mean and permutation population SD. Across folds, the report uses an unweighted mean and population SD of fold-average drops. The mean within-fold permutation SD is separate. No pooled AUC across independently fitted margins is computed. 100 permutations do not create 100 independent students or confidence intervals. Repeated permutations can be identical or feature-equivalent in 8–9-person/zero-heavy folds. No statistical significance or noninferiority claim.

Raw/effectively constant columns, missing counts, training-dropped columns and positive/negative/zero fold counts are recorded per predictor. A constant validation column cannot change under permutation and a training-dropped column is not used in that fit; neither proves educational irrelevance. Negative drops can reflect noise, redundancy or weak fitted behavior and are never clipped. No importance is normalized into a fraction of risk or assigned causal direction.

## Correlation diagnostics and marginal-importance limits

| Predictors | Pairwise n | Pearson | Spearman |
|---|---|---|---|
| materials_accessed / material_session_count | 86 | 0.786 | 0.987 |
| reading_total_seconds / reading_avg_seconds | 21 | 0.936 | 0.945 |
| submission_rate / late_submission_count | 42 | 0.806 | 0.806 |
| material_session_count / reading_total_seconds | 86 | 0.373 | 0.786 |
| materials_accessed / reading_total_seconds | 86 | 0.324 | 0.783 |
| reading_total_seconds / activity_count | 86 | 0.354 | 0.637 |
| late_submission_count / activity_count | 86 | 0.536 | 0.605 |
| material_session_count / activity_count | 86 | 0.662 | 0.565 |

These are pairwise-complete correlations on the 86 genuine development records only, without imputation or target use. Pairwise n differs; undefined correlations (constant feature or fewer than three measurements) remain NULL. correlations.json also reports each original genuine fitting partition, not validation-fitted preprocessing. The displayed pairs are sorted descriptively by absolute Spearman correlation, with no significance threshold.

Correlation can spread/mask marginal importance, and independent shuffling can create implausible combinations of quiz averages/counts, task submissions/scores, and reading totals/averages/session counts. A small individual drop does not establish no joint signal. These diagnostics do not select or alter features. Joint/conditional permutation was not performed, so the report does not claim effects independent of correlated predictors.

## Limitations and permitted Chapter 4 statements

- The endpoint is research-defined later posttest nonparticipation or below-70 performance: 36/37 At-Risk cases in the full cohort are nonparticipation, only one below-threshold performance. Not validated failing-grade prediction.
- Only two OOP classes; class/treatment/opportunity differences may influence predictors even though those metadata are not X. Substantial task/reading missingness and legacy engagement measurements limit interpretation.
- Validation folds have 8–9 students and 1–6 positives; three have a single positive. Recall changes in 100-point steps in singleton-positive folds. Training sets overlap, so fold dispersion is descriptive, not independent uncertainty.
- These same folds supported prior model comparisons and selection; this post hoc analysis is not nested or external validation. Historical holdout remains previously inspected and was not used here.
- Permutation importance measures this fitted model’s performance sensitivity, not an intrinsic educational ranking, causal effect, signed protective relationship or percentage explained. No predictor is removed or declared universally dominant.
- Shortlisted candidates remain provisional; SMOTE remains experimental pending final-methodology approval. The historical five-fold C=1/gamma=auto deployed candidate is a different model and was not re-explained or changed.

It is now supportable to report the observed signed validation score drops, their metric-specific ordering and dispersion for each precisely identified candidate. It remains unsupported to call those causal effects, RBF coefficients, institutional-grade predictors, universal importance or proof of superiority.

## Files and reproduction

configuration.json and manifest.json record exact parameters, environment, authorization and input/source hashes. reconstruction-validation.json records all 30 gates; permutation-scores.json stores baseline/permuted/drop arrays; fold-importance.json and importance-summary.json separate fold/repeat variability; correlations.json and permutation-plan.json document diagnostics and deterministic orders; chapter-4-tables.md supplies adviser-facing tables. No student names, raw IDs, HMAC keys or row-level outcome/prediction exports are included.

Reproduce into a NEW reporting directory only, in the recorded environment:

```powershell
ml/.venv/Scripts/python.exe -B ml/reports/oop-sop2-permutation-importance-v1/analysis.py --authorize-reconstruction --output ml/reports/oop-sop2-permutation-importance-v1-reproduction
```

Software checks: python -B -m unittest discover -s ml/reports/oop-sop2-permutation-importance-v1 -p test_analysis.py. No existing research package is overwritten. Source-preservation hashes are checked before sealing outputs.


## Final independent validation

All 210,000 signed score drops and all fold/overall means and population SDs were independently checked from cached scores; no additional model fitting or prediction was performed. See quality-validation.json and ranking-and-variability.md for explicit repeat/fold dispersion, sign counts and rank stability. Some AUC drops on mechanically constant inputs differ from zero by approximately 1e-16 due to equivalent scorer arithmetic. Raw values are retained; these are numerical roundoff, not genuine importance or meaningful negative effects. Near-zero ranks/sign counts should not be overinterpreted. No feature was removed or configuration designated final.

After reproducing analysis.py into a new directory, use the original package’s verify_results.py --directory NEW_DIRECTORY --finalize to repeat this independent finalization. Verification alone (no --finalize) never writes output.
