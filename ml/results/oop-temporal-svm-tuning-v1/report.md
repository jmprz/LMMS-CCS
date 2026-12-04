# Bounded training-only SVM tuning v1

**Completed 12 fixed configurations, 60 training-CV fits and two selected training-partition fits. No final thesis model selected.**

## Data, partitions and authorization

- Genuine cohort: 108 students / 108 rows / two classes; 37 at-risk, 71 not-at-risk.
- Predictor cutoff: 2026-10-15 17:59:59 UTC+08.
- Training: 86 students (32 at-risk, 54 not-at-risk). Holdout: 22 students (5 at-risk, 17 not-at-risk). Seed 42; student overlap zero.
- Exact baseline holdout AND all five training CV folds reused from saved indices. No new split generated.
- Dataset SHA-256: 2968cb244e7ab89b38f35a1b54719d5f32cccec90373e254da8b0f397c549a92
- Schema SHA-256: 87e402c03bb4a24934f5089ffd23c24d42375384766101283991d3d58892a95c
- Provenance SHA-256: 0756487966cabce556dfd0980cc769198eb5f87fa055e20dff3130e960c1986b
- Saved split SHA-256: a6e94b80e18869a21744dda2eb48bd41d9542b9398276d9e4d9fe3a533318990
- Git commit: 19af8e4abfb4daf3be2c1ae47488ddd2f2109a98. Dirty working tree; executed-source hashes are recorded in manifest.json.
- Authorized only for SVM + native balanced weights and SVM + SMOTE. No other model was tuned. No database connection or writes.

## Predictor and preprocessing scope

`quiz_avg`, `quiz_attempt_count`, `task_avg`, `submission_rate`, `late_submission_count`, `materials_accessed`, `material_session_count`, `reading_total_seconds`, `reading_avg_seconds`, `activity_count`.

The original ten predictors and order remain unchanged. Activity duration and optional attendance are all missing and excluded without zero substitution. Topic JSON, student/class/group/experiment metadata, target, posttest/outcome fields and risk_reason are never X.
Median imputation and StandardScaler are fitted within each training fold. Legitimate zeros remain zero. Weighted SVM has no sampler. SMOTE is inside the existing imbalanced-learn pipeline, fitted only on training rows; k_neighbors=5, random_state=42, sampling_strategy=auto. No FPROG data, new features or synthetic outcome labels.

## Training-only CV search and selection

Untuned center: RBF SVC, C=1, gamma=scale. Fixed grid per strategy: C={0.5,1,2} x gamma={scale,auto}; six configurations each. All other estimator parameters match the respective untuned pipeline.
Selection conventions were recorded in selection-policy.json before search:

1. Reject candidates whose mean CV specificity falls more than 0.05 below the same strategy's untuned mean.
2. Sequentially retain candidates within 0.02 of the remaining best mean recall, F1, balanced accuracy, AUC and specificity. Accuracy is not a selection metric.
3. Apply 0.02 practical-similarity bands to the lowest population SD of recall, F1 and balanced accuracy.
4. Remaining ties prefer smaller C (stronger regularization), then original gamma=scale.

These bands are experiment conventions, not significance thresholds or changes to target semantics. Both untuned reference configurations reproduced their existing CV results exactly. The search received only training rows and labels; historical holdout metrics were excluded from selection inputs.

All entries below are **training CV only**. Rates and SDs use percentage units; AUC is unitless. SD is population SD across five folds, not a confidence interval.

| Strategy | C | Gamma | Accuracy | Precision | Recall | Specificity | F1 | Balanced accuracy | AUC |
|---|---:|---|---:|---:|---:|---:|---:|---:|---:|
| class_weight | 0.5 | scale | 60.52 +/- 9.80 | 49.46 +/- 13.67 | 78.17 +/- 18.64 | 53.36 +/- 12.84 | 58.10 +/- 12.27 | 65.77 +/- 8.51 | 0.718 +/- 0.129 |
| class_weight | 0.5 | auto | 60.52 +/- 9.80 | 49.46 +/- 13.67 | 78.17 +/- 18.64 | 53.36 +/- 12.84 | 58.10 +/- 12.27 | 65.77 +/- 8.51 | 0.718 +/- 0.129 |
| class_weight | 1 | scale | 62.88 +/- 10.50 | 51.67 +/- 15.18 | 78.17 +/- 18.64 | 56.90 +/- 14.31 | 59.67 +/- 12.95 | 67.54 +/- 9.36 | 0.678 +/- 0.110 |
| class_weight | 1 | auto | 62.88 +/- 10.50 | 51.67 +/- 15.18 | 78.17 +/- 18.64 | 56.90 +/- 14.31 | 59.67 +/- 12.95 | 67.54 +/- 9.36 | 0.678 +/- 0.110 |
| class_weight | 2 | scale | 60.52 +/- 13.39 | 49.67 +/- 18.25 | 73.17 +/- 21.89 | 55.36 +/- 15.73 | 56.81 +/- 17.22 | 64.27 +/- 13.26 | 0.662 +/- 0.131 |
| class_weight | 2 | auto | 60.52 +/- 13.39 | 49.67 +/- 18.25 | 73.17 +/- 21.89 | 55.36 +/- 15.73 | 56.81 +/- 17.22 | 64.27 +/- 13.26 | 0.662 +/- 0.131 |
| smote | 0.5 | scale | 64.05 +/- 13.25 | 54.25 +/- 16.14 | 83.17 +/- 20.39 | 57.82 +/- 18.50 | 62.18 +/- 13.19 | 70.50 +/- 9.55 | 0.692 +/- 0.107 |
| smote | 0.5 | auto | 64.05 +/- 13.25 | 54.25 +/- 16.14 | 83.17 +/- 20.39 | 57.82 +/- 18.50 | 62.18 +/- 13.19 | 70.50 +/- 9.55 | 0.689 +/- 0.107 |
| smote | 1 | scale | 65.23 +/- 14.50 | 55.92 +/- 17.69 | 83.17 +/- 20.39 | 59.82 +/- 20.17 | 63.18 +/- 14.27 | 71.50 +/- 10.49 | 0.671 +/- 0.101 |
| smote | 1 | auto | 65.23 +/- 14.50 | 55.92 +/- 17.69 | 83.17 +/- 20.39 | 59.82 +/- 20.17 | 63.18 +/- 14.27 | 71.50 +/- 10.49 | 0.673 +/- 0.102 |
| smote | 2 | scale | 66.41 +/- 13.15 | 56.43 +/- 16.98 | 83.17 +/- 20.39 | 61.36 +/- 18.08 | 63.76 +/- 13.64 | 72.27 +/- 10.15 | 0.674 +/- 0.118 |
| smote | 2 | auto | 66.41 +/- 13.15 | 56.43 +/- 16.98 | 83.17 +/- 20.39 | 61.36 +/- 18.08 | 63.76 +/- 13.64 | 72.27 +/- 10.15 | 0.681 +/- 0.115 |

### Locked choices

| Strategy | Selected C | Gamma | CV recall | CV F1 | CV balanced accuracy | CV AUC |
|---|---:|---|---:|---:|---:|---:|
| class_weight | 0.5 | scale | 78.17% | 0.581 | 0.658 | 0.718 |
| smote | 1 | auto | 83.17% | 0.632 | 0.715 | 0.673 |

Both choices were serialized in selected-configurations.json and hash-locked before either final fit/holdout evaluation. Full stage-by-stage candidate elimination is preserved in that file.

Weighted C=0.5 retained the same recall as C=1. Its F1 and balanced accuracy were lower by less than the predeclared two-point bands, while AUC was higher; the fixed policy selected the stronger-regularization setting. This is a trade-off, not a general improvement.
SMOTE C=2 had the numerically highest F1 and balanced accuracy, but gains over C=1 were below one percentage point and occurred in only one fold. The fixed practical-similarity/simplicity rule selected C=1,gamma=auto. The selected gamma change did not change classification metrics; its mean AUC difference from gamma=scale was tiny.

### Selected candidates versus untuned CV

Rate deltas are percentage points; AUC delta is unitless. Fold counts show strict improvements out of five.

| Strategy | Recall delta | F1 delta | BA delta | Specificity delta | AUC delta | Improving folds recall/F1/BA |
|---|---:|---:|---:|---:|---:|---|
| class_weight | +0.00 | -1.57 | -1.77 | -3.54 | +0.0404 | 0/0/0 |
| smote | +0.00 | +0.00 | +0.00 | +0.00 | +0.0019 | 0/0/0 |

## One-time holdout evaluation of locked choices

Only after both CV choices were locked, each selected pipeline fitted all 86 original training rows (with fit-only weighting or SMOTE) and evaluated once on the same 22 original real holdout observations. No search or parameter change followed holdout inspection.
Confusion matrices use actual rows / predicted columns: [[TN,FP],[FN,TP]], order [not_at_risk,at_risk]. Rates are percentages; AUC uses uncalibrated SVM decision scores.

| Strategy | Matrix | Accuracy | Precision | Recall | Specificity | F1 | Balanced accuracy | AUC |
|---|---|---:|---:|---:|---:|---:|---:|---:|
| class_weight | [[12,5],[1,4]] | 72.73 | 44.44 | 80.00 | 70.59 | 57.14 | 75.29 | 0.688 |
| smote | [[12,5],[1,4]] | 72.73 | 44.44 | 80.00 | 70.59 | 57.14 | 75.29 | 0.688 |

Both selected candidates match their untuned counterparts' holdout metrics: four detected risk cases, one missed risk case, twelve true negatives, five false positives. There is no holdout improvement to claim. The holdout was already inspected in previous experiments and is not fresh independent confirmation.

## Training counts and reproducibility

| Strategy | Real training rows | Original counts (not / risk) | Effective counts (not / risk) | Added points | Weighting / sampler |
|---|---:|---|---|---:|---|
| class_weight | 86 | 54 / 32 | 54 / 32 | 0 | balanced weights; not-at-risk=0.7962962963, at-risk=1.34375 |
| smote | 86 | 54 / 32 | 54 / 54 | 22 | SMOTE k=5, seed=42, auto |

Still 86 genuine training students and 108 genuine study participants. SMOTE's 22 interpolated final-fit points are not extra students. Each CV fit has its own weights/sampler and medians; all validation/test rows remain real and unsampled.
Exact parameters, library versions, input/source/model hashes, class counts, fold metrics and preprocessing are in JSON companions. Saved split bytes match baseline. Policy and selection locking events:

| Event | Strategy | UTC timestamp |
|---|---|---|
| policy_locked_before_search |  | 2026-10-21T07:33:38.910154+00:00 |
| both_choices_locked_before_any_holdout_evaluation |  | 2026-10-21T07:33:39.845938+00:00 |
| selected_training_fit_complete | class_weight | 2026-10-21T07:33:39.851390+00:00 |
| single_holdout_evaluation_complete | class_weight | 2026-10-21T07:33:39.859608+00:00 |
| selected_training_fit_complete | smote | 2026-10-21T07:33:39.875850+00:00 |
| single_holdout_evaluation_complete | smote | 2026-10-21T07:33:39.884232+00:00 |

Library versions: python=3.13.9, numpy=2.3.3, pandas=2.3.3, scipy=1.16.2, scikit-learn=1.7.2, imbalanced-learn=0.14.0, joblib=1.5.2, threadpoolctl=3.6.0.

## Testing and preservation

- Python suite: **150 passed**, one existing Windows CPU-detection warning in a SMOTE software test. Actual tuning runtime warnings: none.
- Tests verify training-only search, no holdout rows in fits, sampling only in training, twelve configurations, 60 CV fits then two final fits, both selections locked before holdout use, exactly one holdout evaluation per strategy, artifact-tamper refusal and safe output collisions.
- All **405** previously fingerprinted files remained unchanged, including datasets/companions, frozen v5, original baseline results, imbalance-v1, baseline snapshot, accepted FPROG artifacts, .env and pre-existing ml.zip.
- No database connections/writes, Laravel changes, label generation, FPROG augmentation or final-model deployment.
- Added source/docs/tests: ml/lmms_ml/temporal_svm_tuning.py, ml/tests/test_temporal_svm_tuning.py, ml/OOP_SVM_TUNING.md. No existing source files edited.
- Test command from ml/: .venv/Scripts/python.exe -m pytest -q. Reproduction command is documented in ml/OOP_SVM_TUNING.md; any authorized reproduction needs a new output directory.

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
- Only twelve fixed SVM/strategy configurations were compared on the existing training folds; CV selection estimates are optimistic because the same folds select and describe configurations (no nested-CV claim).
- The holdout was already inspected in prior baseline/imbalance experiments. One evaluation per selected strategy here does not make it a fresh independent test set.
- The 0.02 practical-similarity bands and 0.05 allowable mean-specificity decrease are predeclared CV selection conventions, not clinical/institutional thresholds or changes to the academic target.
- SMOTE interpolations are training-only numerical points, not extra genuine students; fractional counts and implausible combinations remain possible. No FPROG data were loaded.
- No kernel search, seed search, threshold optimization, feature selection, tuning of SMOTE neighbors, final model selection, full-cohort refit or deployment.

## Research decision

1. **No material overall improvement from bounded tuning.** Recall did not increase for either selected strategy. Weighted C=0.5 improved CV AUC but slightly reduced CV F1/BA/specificity. SMOTE's selected gamma change yielded essentially unchanged CV performance. Neither improved holdout metrics.
2. **SMOTE SVM has the strongest minority-detection CV evidence of these two selected candidates**, with higher recall/F1/BA/specificity means; weighting has higher AUC and slightly lower recall SD. Do not collapse this trade-off into an accuracy ranking or a final selection.
3. **SMOTE remains a defensible candidate for review, not a proven requirement over class weighting.** Both have the same tiny holdout confusion matrix; SMOTE adds interpolation assumptions and needs separate justification. Simpler untuned/weighted candidates remain valid comparators.
4. **Neither configuration is sufficiently validated to declare a final thesis model.** Recall SD remains roughly 19-20 percentage points, the CV selection estimates are not nested validation, and the reused test has only five risk cases. Stop further holdout-driven experimentation; any final review must acknowledge these limitations or obtain genuinely independent data.
5. **Additional FPROG/generative augmentation is not shown necessary.** More genuine observations and independently assessed later outcomes are more directly relevant to the evidence gap; do not initiate another augmentation or tuning run without a separate methodological review.
