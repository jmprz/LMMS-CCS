# Controlled OOP temporal imbalance comparison v1

Completed **22 valid model/strategy combinations**. Gradient Boosting and KNN class weighting are unsupported and were not fitted. No final model selected.

## Dataset, split and integrity

- Genuine cohort: 108 rows / 108 unique students / 2 classes; 37 at-risk, 71 not-at-risk.
- Prediction cutoff: 2026-10-15 17:59:59 UTC+08.
- Training: 86 real students (32 at-risk, 54 not-at-risk). Holdout: 22 real students (5 at-risk, 17 not-at-risk).
- Seed 42. Exact saved holdout AND all five grouped/stratified CV partitions reused. No splitter invoked; zero student overlap.
- Dataset SHA-256: 2968cb244e7ab89b38f35a1b54719d5f32cccec90373e254da8b0f397c549a92
- Schema SHA-256: 87e402c03bb4a24934f5089ffd23c24d42375384766101283991d3d58892a95c
- Provenance SHA-256: 0756487966cabce556dfd0980cc769198eb5f87fa055e20dff3130e960c1986b
- Reused split SHA-256: a6e94b80e18869a21744dda2eb48bd41d9542b9398276d9e4d9fe3a533318990
- Git commit: 19af8e4abfb4daf3be2c1ae47488ddd2f2109a98; dirty working tree. Manifest hashes identify executed source.
- All six none variants reproduced original metrics, preprocessing and CV results exactly. Saved none pipelines also produced identical predictions and scores to the historical models across all 108 observations; this was an integrity check, not a new fit or selection step.
- All 349 previously fingerprinted files remained unchanged, including labeled cohort companions, historical baseline results, frozen v5, baseline research snapshot, existing synthetic files, .env and pre-existing untracked ml.zip.
- 146 Python tests passed. One existing Windows CPU-detection warning arose in a SMOTE software test; actual experiment runtime warnings: none.
- No database connections or writes; no Laravel code or behavior changes.

## Predictors and preprocessing

`quiz_avg`, `quiz_attempt_count`, `task_avg`, `submission_rate`, `late_submission_count`, `materials_accessed`, `material_session_count`, `reading_total_seconds`, `reading_avg_seconds`, `activity_count`.

Entirely missing activity_duration_seconds and optional attendance_rate remain excluded without zero substitution. No constant retained predictors. Topic JSON and all identity/class/experiment/outcome/provenance metadata remain outside X.
Training-fold median imputation preserves legitimate zeros. LR/SVM/KNN use StandardScaler. Other tree variants are unscaled except the already-approved SMOTE pipeline, which scales every model before Euclidean-neighbor interpolation. No new feature selection or missing indicators.

| Predictor | Missing / 108 | Missing % |
|---|---:|---:|
| quiz_avg | 12 | 11.11 |
| quiz_attempt_count | 0 | 0.00 |
| task_avg | 55 | 50.93 |
| submission_rate | 53 | 49.07 |
| late_submission_count | 0 | 0.00 |
| materials_accessed | 0 | 0.00 |
| material_session_count | 0 | 0.00 |
| reading_total_seconds | 0 | 0.00 |
| reading_avg_seconds | 83 | 76.85 |
| activity_count | 0 | 0.00 |
| activity_duration_seconds | 108 | 100.00 |
| attendance_rate | 108 | 100.00 |

## Holdout metrics

Positive class: at_risk. Confusion matrices = [[TN, FP], [FN, TP]]; actual rows, predicted columns. Rates are percentages; AUC unitless. SVM AUC uses uncalibrated decision scores.

| Model | Strategy | Matrix | Accuracy | Precision | Recall | Specificity | F1 | Balanced accuracy | AUC |
|---|---|---|---:|---:|---:|---:|---:|---:|---:|
| Logistic Regression | none | [[17,0],[3,2]] | 86.36 | 100.00 | 40.00 | 100.00 | 57.14 | 70.00 | 0.782 |
| Logistic Regression | class_weight | [[14,3],[2,3]] | 77.27 | 50.00 | 60.00 | 82.35 | 54.55 | 71.18 | 0.765 |
| Logistic Regression | random_over | [[14,3],[2,3]] | 77.27 | 50.00 | 60.00 | 82.35 | 54.55 | 71.18 | 0.735 |
| Logistic Regression | smote | [[13,4],[2,3]] | 72.73 | 42.86 | 60.00 | 76.47 | 50.00 | 68.24 | 0.759 |
| Decision Tree | none | [[15,2],[4,1]] | 72.73 | 33.33 | 20.00 | 88.24 | 25.00 | 54.12 | 0.412 |
| Decision Tree | class_weight | [[12,5],[4,1]] | 59.09 | 16.67 | 20.00 | 70.59 | 18.18 | 45.29 | 0.447 |
| Decision Tree | random_over | [[15,2],[3,2]] | 77.27 | 50.00 | 40.00 | 88.24 | 44.44 | 64.12 | 0.512 |
| Decision Tree | smote | [[16,1],[4,1]] | 77.27 | 50.00 | 20.00 | 94.12 | 28.57 | 57.06 | 0.459 |
| Random Forest | none | [[14,3],[4,1]] | 68.18 | 25.00 | 20.00 | 82.35 | 22.22 | 51.18 | 0.559 |
| Random Forest | class_weight | [[14,3],[4,1]] | 68.18 | 25.00 | 20.00 | 82.35 | 22.22 | 51.18 | 0.582 |
| Random Forest | random_over | [[13,4],[4,1]] | 63.64 | 20.00 | 20.00 | 76.47 | 20.00 | 48.24 | 0.594 |
| Random Forest | smote | [[14,3],[4,1]] | 68.18 | 25.00 | 20.00 | 82.35 | 22.22 | 51.18 | 0.524 |
| Gradient Boosting | none | [[16,1],[4,1]] | 77.27 | 50.00 | 20.00 | 94.12 | 28.57 | 57.06 | 0.276 |
| Gradient Boosting | random_over | [[16,1],[4,1]] | 77.27 | 50.00 | 20.00 | 94.12 | 28.57 | 57.06 | 0.288 |
| Gradient Boosting | smote | [[14,3],[4,1]] | 68.18 | 25.00 | 20.00 | 82.35 | 22.22 | 51.18 | 0.359 |
| SVM | none | [[16,1],[4,1]] | 77.27 | 50.00 | 20.00 | 94.12 | 28.57 | 57.06 | 0.688 |
| SVM | class_weight | [[12,5],[1,4]] | 72.73 | 44.44 | 80.00 | 70.59 | 57.14 | 75.29 | 0.688 |
| SVM | random_over | [[12,5],[2,3]] | 68.18 | 37.50 | 60.00 | 70.59 | 46.15 | 65.29 | 0.653 |
| SVM | smote | [[12,5],[1,4]] | 72.73 | 44.44 | 80.00 | 70.59 | 57.14 | 75.29 | 0.688 |
| KNN | none | [[16,1],[4,1]] | 77.27 | 50.00 | 20.00 | 94.12 | 28.57 | 57.06 | 0.712 |
| KNN | random_over | [[16,1],[4,1]] | 77.27 | 50.00 | 20.00 | 94.12 | 28.57 | 57.06 | 0.682 |
| KNN | smote | [[14,3],[3,2]] | 72.73 | 40.00 | 40.00 | 82.35 | 40.00 | 61.18 | 0.700 |

## Training-only cross-validation

Five exact stored training-group folds. Mean +/- population SD across folds, not confidence intervals. Rates and SDs use percentage units; AUC unitless. Validation and holdout retain original real observations.

| Model | Strategy | Accuracy | Precision | Recall | Specificity | F1 | Balanced accuracy | AUC |
|---|---|---:|---:|---:|---:|---:|---:|---:|
| Logistic Regression | none | 57.06 +/- 7.35 | 33.71 +/- 21.39 | 29.43 +/- 16.75 | 77.31 +/- 15.68 | 29.43 +/- 15.10 | 53.37 +/- 5.51 | 0.662 +/- 0.134 |
| Logistic Regression | class_weight | 60.52 +/- 6.39 | 49.00 +/- 14.41 | 67.46 +/- 21.60 | 58.44 +/- 13.46 | 54.07 +/- 11.69 | 62.95 +/- 7.67 | 0.671 +/- 0.135 |
| Logistic Regression | random_over | 60.52 +/- 6.39 | 47.86 +/- 11.87 | 60.60 +/- 13.26 | 61.44 +/- 7.96 | 52.17 +/- 10.16 | 61.02 +/- 7.36 | 0.649 +/- 0.104 |
| Logistic Regression | smote | 57.06 +/- 8.24 | 46.00 +/- 13.23 | 59.38 +/- 14.65 | 58.44 +/- 13.46 | 49.30 +/- 9.20 | 58.91 +/- 7.37 | 0.645 +/- 0.126 |
| Decision Tree | none | 62.94 +/- 8.65 | 51.60 +/- 16.57 | 49.30 +/- 13.94 | 73.07 +/- 10.49 | 48.15 +/- 12.62 | 61.18 +/- 7.63 | 0.654 +/- 0.091 |
| Decision Tree | class_weight | 65.16 +/- 4.81 | 60.16 +/- 21.03 | 65.16 +/- 25.53 | 69.85 +/- 16.74 | 54.68 +/- 10.41 | 67.50 +/- 6.46 | 0.663 +/- 0.037 |
| Decision Tree | random_over | 64.05 +/- 6.09 | 54.50 +/- 14.78 | 56.52 +/- 16.13 | 71.53 +/- 11.46 | 52.04 +/- 8.29 | 64.03 +/- 5.72 | 0.646 +/- 0.087 |
| Decision Tree | smote | 64.05 +/- 8.87 | 52.44 +/- 16.11 | 51.02 +/- 18.89 | 72.83 +/- 11.84 | 49.01 +/- 15.47 | 61.92 +/- 9.06 | 0.648 +/- 0.079 |
| Random Forest | none | 65.23 +/- 6.64 | 51.42 +/- 14.92 | 57.38 +/- 29.86 | 70.94 +/- 10.99 | 51.07 +/- 17.04 | 64.16 +/- 10.59 | 0.655 +/- 0.065 |
| Random Forest | class_weight | 62.94 +/- 10.12 | 46.90 +/- 13.46 | 55.16 +/- 31.91 | 68.61 +/- 8.18 | 48.06 +/- 19.65 | 61.88 +/- 13.59 | 0.664 +/- 0.056 |
| Random Forest | random_over | 62.94 +/- 8.65 | 49.84 +/- 6.75 | 60.02 +/- 21.55 | 66.61 +/- 10.83 | 52.15 +/- 12.57 | 63.31 +/- 8.66 | 0.640 +/- 0.049 |
| Random Forest | smote | 64.12 +/- 9.19 | 50.42 +/- 8.92 | 65.87 +/- 27.37 | 64.94 +/- 12.49 | 54.31 +/- 15.28 | 65.41 +/- 10.10 | 0.666 +/- 0.078 |
| Gradient Boosting | none | 60.59 +/- 7.80 | 49.99 +/- 13.70 | 57.94 +/- 31.70 | 65.62 +/- 23.07 | 47.05 +/- 16.41 | 61.78 +/- 8.43 | 0.588 +/- 0.120 |
| Gradient Boosting | random_over | 65.23 +/- 9.98 | 57.38 +/- 18.89 | 60.16 +/- 28.57 | 72.42 +/- 18.45 | 52.61 +/- 16.90 | 66.29 +/- 10.21 | 0.635 +/- 0.154 |
| Gradient Boosting | smote | 62.94 +/- 6.86 | 50.00 +/- 6.95 | 57.94 +/- 31.70 | 69.16 +/- 16.13 | 48.36 +/- 17.11 | 63.55 +/- 8.22 | 0.644 +/- 0.103 |
| SVM | none | 62.94 +/- 10.12 | 58.33 +/- 24.72 | 40.73 +/- 13.80 | 79.32 +/- 15.57 | 43.73 +/- 11.59 | 60.03 +/- 8.40 | 0.637 +/- 0.111 |
| SVM | class_weight | 62.88 +/- 10.50 | 51.67 +/- 15.18 | 78.17 +/- 18.64 | 56.90 +/- 14.31 | 59.67 +/- 12.95 | 67.54 +/- 9.36 | 0.678 +/- 0.110 |
| SVM | random_over | 65.23 +/- 14.50 | 55.22 +/- 18.71 | 78.17 +/- 18.64 | 61.36 +/- 18.08 | 61.76 +/- 16.04 | 69.77 +/- 11.96 | 0.656 +/- 0.115 |
| SVM | smote | 65.23 +/- 14.50 | 55.92 +/- 17.69 | 83.17 +/- 20.39 | 59.82 +/- 20.17 | 63.18 +/- 14.27 | 71.50 +/- 10.49 | 0.671 +/- 0.101 |
| KNN | none | 60.65 +/- 8.92 | 47.00 +/- 13.59 | 49.22 +/- 21.62 | 71.53 +/- 9.56 | 44.87 +/- 15.02 | 60.38 +/- 8.78 | 0.644 +/- 0.104 |
| KNN | random_over | 60.46 +/- 4.37 | 48.89 +/- 13.33 | 64.46 +/- 11.21 | 60.32 +/- 9.52 | 53.47 +/- 8.11 | 62.39 +/- 4.06 | 0.667 +/- 0.081 |
| KNN | smote | 66.54 +/- 12.99 | 52.92 +/- 15.08 | 73.73 +/- 26.95 | 65.64 +/- 9.88 | 59.21 +/- 18.53 | 69.69 +/- 13.47 | 0.688 +/- 0.148 |

## Paired changes against the same model's none baseline

Rate differences are percentage points. Improving-fold counts are out of five; ties do not count as improvements.

| Model | Strategy | Test recall delta | Test F1 delta | Test BA delta | CV recall delta | CV F1 delta | CV BA delta | Improving CV folds recall/F1/BA |
|---|---|---:|---:|---:|---:|---:|---:|---|
| Logistic Regression | class_weight | +20.00 | -2.60 | +1.18 | +38.03 | +24.65 | +9.58 | 4/4/4 |
| Logistic Regression | random_over | +20.00 | -2.60 | +1.18 | +31.17 | +22.74 | +7.65 | 4/4/4 |
| Logistic Regression | smote | +20.00 | -7.14 | -1.76 | +29.95 | +19.88 | +5.54 | 5/4/3 |
| Decision Tree | class_weight | +0.00 | -6.82 | -8.82 | +15.86 | +6.54 | +6.32 | 3/4/4 |
| Decision Tree | random_over | +20.00 | +19.44 | +10.00 | +7.22 | +3.90 | +2.84 | 3/3/3 |
| Decision Tree | smote | +0.00 | +3.57 | +2.94 | +1.71 | +0.86 | +0.74 | 2/4/4 |
| Random Forest | class_weight | +0.00 | +0.00 | +0.00 | -2.22 | -3.01 | -2.28 | 0/1/1 |
| Random Forest | random_over | +0.00 | -2.22 | -2.94 | +2.63 | +1.08 | -0.85 | 2/2/2 |
| Random Forest | smote | +0.00 | +0.00 | +0.00 | +8.49 | +3.24 | +1.25 | 2/2/1 |
| Gradient Boosting | random_over | +0.00 | +0.00 | +0.00 | +2.22 | +5.57 | +4.51 | 1/2/2 |
| Gradient Boosting | smote | +0.00 | -6.35 | -5.88 | +0.00 | +1.31 | +1.77 | 0/2/2 |
| SVM | class_weight | +60.00 | +28.57 | +18.24 | +37.44 | +15.94 | +7.51 | 5/5/4 |
| SVM | random_over | +40.00 | +17.58 | +8.24 | +37.44 | +18.04 | +9.74 | 5/5/5 |
| SVM | smote | +60.00 | +28.57 | +18.24 | +42.44 | +19.45 | +11.47 | 5/5/5 |
| KNN | random_over | +0.00 | +0.00 | +0.00 | +15.24 | +8.60 | +2.02 | 3/3/2 |
| KNN | smote | +20.00 | +11.43 | +4.12 | +24.51 | +14.34 | +9.31 | 4/4/3 |

## Weighting and resampling

Every final fit begins with 86 genuine training students: 54 not-at-risk and 32 at-risk. Effective row counts are never participant counts.

| Strategy | Valid models | Effective rows (not-at-risk / at-risk) | Added rows | Configuration |
|---|---|---|---:|---|
| none | All six | 86 (54 / 32) | 0 | No weighting/sampling |
| class_weight | LR, DT, RF, SVM | 86 (54 / 32) | 0 | balanced; final-fit weights: not-at-risk=0.7962962963, at-risk=1.34375; recomputed separately within each training fold |
| random_over | All six | 108 (54 / 54) | 22 duplicated | RandomOverSampler; sampling_strategy=auto, random_state=42, shrinkage=None |
| smote | All six | 108 (54 / 54) | 22 interpolated | SMOTE; sampling_strategy=auto, random_state=42, k_neighbors=5 |

Synthetic FPROG observations used: zero. SMOTE creates numerical training points, not additional real students. Validation/test synthetic or resampled rows: zero.

| CV fold | Original fit rows | Original fit counts (not / risk) | Effective sampled rows | Added rows | Original validation rows |
|---|---:|---|---:|---:|---:|
| 1 | 68 | 45 / 23 | 90 | 22 | 18 |
| 2 | 69 | 41 / 28 | 82 | 13 | 17 |
| 3 | 69 | 44 / 25 | 88 | 19 | 17 |
| 4 | 69 | 42 / 27 | 84 | 15 | 17 |
| 5 | 69 | 44 / 25 | 88 | 19 | 17 |

Per-variant/fold JSON retains effective counts, native weights, resampler parameters, retained columns and imputation medians. Estimator parameters match the baseline except the approved native class_weight change.

## Interpretation and stability

- **SVM + SMOTE:** CV recall 83.17% +/- 20.39, F1 63.18% +/- 14.27, balanced accuracy 71.50% +/- 10.49. Recall/F1/BA improve in all five folds versus SVM none. Holdout recall rises from 20% to 80% (4/5), F1 from 28.57% to 57.14%, BA from 57.06% to 75.29%; specificity falls from 94.12% to 70.59%, with five false positives. AUC remains .688.
- **SVM + class_weight:** CV recall 78.17% +/- 18.64, F1 59.67% +/- 12.95, BA 67.54% +/- 9.36. Recall/F1 improve in all five folds, BA in four. Same holdout matrix as SVM + SMOTE, with no interpolated observations.
- **SVM + random_over:** CV recall 78.17%, F1 61.76%, BA 69.77%; all three improve in all five folds. Holdout recall is 60%, illustrating small-sample variation.
- **LR + class_weight:** holdout recall rises from 40% to 60% while specificity remains 82.35%; BA rises from 70.00% to 71.18%, but holdout F1 falls from 57.14% to 54.55%. CV recall/F1/BA improve in four folds. LR + random_over shows lower CV variability but somewhat lower means.
- Improvements are not universal. RF weighting lowers mean CV F1/BA and does not improve recall; RF sampling has mixed fold-level gains. Weighted Decision Tree has CV BA 67.50% but holdout BA 45.29%. KNN + SMOTE has CV BA 69.69% but holdout BA 61.18% and substantial fold variability. These are generalization/instability warnings, not definitive proof of overfitting from one split.
- Gradient Boosting remains weak on holdout AUC across strategies (.276-.359), despite some CV improvements. No holdout-only apparent winner should replace training-CV review.
- No method predicts almost everyone as at-risk on holdout: predicted-risk counts range from 2 to 9 of 22. SVM weighting/SMOTE predict 9 at-risk, including five false positives. Consider fold specificity as well as sensitivity.
- An always-not-at-risk prediction achieves 77.27% holdout accuracy and zero risk recall. Accuracy is secondary. Improvements are descriptive; no significance claim is made.

## Limitations

- Of 37 at-risk observations, 36 reflect verified mapped posttest nonparticipation and only one reflects below-70 performance. Models may primarily capture later nonparticipation, not low-score performance.
- 108 genuine students from two classes are a small, class-specific cohort; no population-wide or external-validation claim is supported.
- Only five at-risk students occur in the 22-student holdout. One changed risk prediction changes sensitivity by 20 percentage points.
- GroupShuffleSplit is seeded and group-disjoint, not explicitly stratified. Both labels are checked; holdout balance differs from training balance.
- OOPRG_2A is experimental and OOPRG_2B control. Assignment is never X, but intervention, class differences and opportunity differences may confound interpretation.
- Missingness is substantial for task and reading averages. Existing reading durations may include legacy measurements; numeric coverage does not establish verified active engagement.
- Activity duration and optional attendance are all missing and excluded without zero substitution. Structured topic JSON has no approved scalar encoding and is not X.
- No hyperparameter tuning, automatic winner selection, threshold optimization, full-data refit or deployment. Holdout metrics are descriptive and must not drive final model selection.
- This research-observed temporal target is not an official institutional final grade. No additional offline exemption documents were supplied.
- The exact baseline holdout and all five CV folds were read from saved indices, not regenerated. Repeated inspection of this small holdout does not provide independent confirmation; no tuning or final selection may use it.
- SMOTE is training-only numerical interpolation, not additional genuine students. It can create fractional counts and educationally implausible combinations; no synthetic FPROG observations are used.
- The existing approved SMOTE pipeline scales all models before interpolation, including trees. This exception is retained; its tree results reflect both the sampling strategy and this prescribed preprocessing difference.
- Fold metrics are dependent and small-sample estimates. Population SD across five folds is descriptive, not a confidence interval or proof of significant improvement.

## Reproduction and files

Run the exact command in ml/OOP_IMBALANCE.md with a new unique output path for any separately authorized reproduction. Do not rerun into this result directory.
manifest.json records input/source/model hashes, Git commit and dirty state, Python/library versions, parameters and every fold's metrics/preprocessing. split-indices.json is copied byte-for-byte. comparison.csv/json, confusion-matrices.json, validation.json, limitations.txt, and 22 per-variant metrics/model pairs are retained.
New source/docs/tests: ml/lmms_ml/temporal_imbalance.py, ml/tests/test_temporal_imbalance.py, ml/OOP_IMBALANCE.md. No existing source files edited. Test command from ml/: .venv/Scripts/python.exe -m pytest -q; 146 passed.

## Research recommendation

1. Standard imbalance methods produced practically sizeable minority-recall gains in this fixed experiment, most clearly for SVM. This is not statistical proof or external validation.
2. Review **SVM + class_weight** and **SVM + SMOTE** first, with SVM + random_over and LR + class_weight as useful comparators. SVM + SMOTE has the strongest training-CV recall/F1/BA means; weighting is a simpler alternative without interpolated feature-space points. Review trade-offs and fold variability rather than declaring a holdout winner.
3. Standard imbalance handling is sufficient for the next methodological review stage; these results do not establish deployment readiness or a final thesis model.
4. These findings do not establish a need for additional FPROG/generative augmentation. Defer it unless a separate research rationale and training-only calibration protocol are approved. SMOTE here is already a controlled interpolation experiment.
5. Do not tune hyperparameters now. First approve and predeclare a strategy using training-only CV and the research priorities. Any later bounded tuning must remain inside training-group CV; repeated use of the inspected holdout cannot serve as fresh independent confirmation. **No final model is selected.**
