# Final SOP 1 analysis: six original baseline classifiers

**Selected baseline research classifier: K-Nearest Neighbors, k=5, weights=uniform, p=2.** Selection is scoped to the six original no-resampling/no-class-weighting configurations and the requested recall/BA emphasis.

No new training, inference, labels, database access, synthetic data or holdout-based model selection occurred. This final baseline-only report does not rewrite the earlier all-strategy analysis, designate a universal winner or change deployment.

## 1. Verified comparison conditions

| Condition | Verified evidence |
|---|---|
| Genuine cohort | 108 students / 108 historical OOP observations; 37 At-Risk and 71 Not At-Risk |
| Development / historical holdout | 86 development (32/54 labels); 22 historical holdout (5/17), excluded from this selection |
| Validation design | Same saved seed-42 ten-fold StratifiedGroupKFold assignments; 77–78 genuine fit and 8–9 genuine validation students per fold |
| Group separation | Zero student overlap; each development student contributes one genuine OOF validation prediction per algorithm |
| Prediction cutoff and features | 2026-10-15 17:59:59 Asia/Manila; exactly the same ten frozen numerical model inputs in every fold |
| Imputation | Same genuine-training-fold median values across all six algorithms; no missing-to-zero substitution |
| Scaling | Original LR/SVM/KNN use training-fold StandardScaler; Decision Tree/Random Forest/Gradient Boosting use no scaler |
| Imbalance treatment | None for all six, in all ten folds: no sampler, no added training rows and no class_weight |
| Settings and data | Fixed recorded baseline hyperparameters, labels, software, source dataset hash and split hash preserved |

The development population, X schema and validation folds are equivalent. Scaling conventions differ appropriately as recorded in the original pipelines; the analysis does not falsely claim identical preprocessing for all algorithms. Performance therefore compares these fixed baseline pipelines, not all possible implementations or tuned versions of each algorithm.

The exact model inputs are: `quiz_avg`, `quiz_attempt_count`, `task_avg`, `submission_rate`, `late_submission_count`, `materials_accessed`, `material_session_count`, `reading_total_seconds`, `reading_avg_seconds`, `activity_count`.

## 2. Complete seven-metric comparison

| Baseline classifier | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| Logistic Regression | 63.89 ± 15.97 | 47.50 ± 39.45 | 29.67 ± 30.38 | 84.79 ± 18.03 | 0.297 ± 0.232 | 57.23 ± 14.86 | 0.571 ± 0.255 |
| Decision Tree | 51.25 ± 13.26 | 22.50 ± 29.36 | 21.83 ± 32.51 | 69.75 ± 19.31 | 0.194 ± 0.250 | 45.79 ± 18.34 | 0.490 ± 0.252 |
| Random Forest | 62.64 ± 12.61 | 48.00 ± 38.22 | 41.50 ± 33.02 | 71.68 ± 17.17 | 0.405 ± 0.298 | 56.59 ± 18.34 | 0.575 ± 0.292 |
| Gradient Boosting | 55.69 ± 14.35 | 36.00 ± 34.48 | 37.00 ± 33.18 | 61.92 ± 25.28 | 0.336 ± 0.289 | 49.46 ± 20.97 | 0.457 ± 0.312 |
| Support Vector Machine | 63.61 ± 17.99 | 44.50 ± 37.04 | 39.17 ± 36.42 | 81.27 ± 20.32 | 0.349 ± 0.270 | 60.22 ± 16.67 | 0.734 ± 0.202 |
| K-Nearest Neighbors | 63.61 ± 18.49 | 46.67 ± 33.16 | 58.17 ± 38.17 | 72.43 ± 15.55 | 0.447 ± 0.277 | 65.30 ± 18.65 | 0.643 ± 0.228 |

Cells are copied saved mean ± population SD across ten folds. Five rate metrics are shown as percent ± percentage points; F1/AUC remain 0–1. Unrounded values are retained in saved-baseline-evidence.json. No holdout metric is exported. AUC uses positive-class probabilities where provided, and uncalibrated decision scores for SVM. The unchanged precision/recall/F1 zero_division=0 convention applies. SD is descriptive, not a significance test or confidence interval.

## 3. Metric rankings

| Baseline classifier | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| Logistic Regression | 1 | 2 | 5 | 1 | 5 | 3 | 4 |
| Decision Tree | 6 | 6 | 6 | 5 | 6 | 6 | 5 |
| Random Forest | 4 | 1 | 2 | 4 | 2 | 4 | 3 |
| Gradient Boosting | 5 | 5 | 4 | 6 | 4 | 5 | 6 |
| Support Vector Machine | 2 | 4 | 3 | 2 | 3 | 2 | 1 |
| K-Nearest Neighbors | 2 | 3 | 1 | 3 | 1 | 1 | 2 |

Ranks use unrounded saved means, higher-is-better, with competition ranks for exact ties. SVM and KNN tie at 63.61% mean accuracy. There is no averaged rank or invented weighted score. The requested recall/BA emphasis determines the choice, with remaining metrics and variability used to explain trade-offs.

## 4. Baseline model-selection rationale

- **KNN is the baseline choice:** highest mean recall (58.17%), BA (65.30%) and F1 (0.447). It is also second on AUC (0.643). Its precision (46.67%) and specificity (72.43%) remain important limits, not automatic approval thresholds.
- **Logistic Regression is more conservative:** highest mean specificity (84.79%) and narrowly highest accuracy (63.89%), but much lower recall (29.67%) and BA (57.23%). The 0.28-point accuracy difference from KNN is not evidence of significance.
- **Baseline SVM ranks first on AUC (0.734)** and second on BA (60.22%), but its unchanged decision boundary yields only 39.17% mean recall and F1 0.349. Ranking discrimination does not replace actual positive detection at the fixed threshold. No threshold tuning or SMOTE result is used to favor it.
- **Random Forest has highest mean precision (48.00%)** and second-highest recall (41.50%), but lower BA (56.59%) and F1 (0.405) than KNN. Its pooled true-positive count ties KNN, which qualifies the fold-mean advantage.
- **Decision Tree and Gradient Boosting** have lower mean recall/BA/F1 than KNN in these configurations. Their recorded AUCs are around/below 0.5, but small-sample uncertainty prevents a statistical claim of below-chance performance.

The conclusion is **most suitable among the six evaluated baselines for this SOP**, not most accurate under every criterion, statistically superior, universally optimal or ready for general CCS deployment.

## 5. Pooled genuine out-of-fold confusion matrices

| Baseline | Pooled OOF [[TN,FP],[FN,TP]] | False positives | False negatives | True positives | Saved pooled recall | Saved pooled BA |
|---|---|---|---|---|---|---|
| Logistic Regression | [[46, 8], [23, 9]] | 8 | 23 | 9 | 28.12% | 56.66% |
| Decision Tree | [[37, 17], [25, 7]] | 17 | 25 | 7 | 21.88% | 45.20% |
| Random Forest | [[39, 15], [17, 15]] | 15 | 17 | 15 | 46.88% | 59.55% |
| Gradient Boosting | [[35, 19], [19, 13]] | 19 | 19 | 13 | 40.62% | 52.72% |
| Support Vector Machine | [[45, 9], [22, 10]] | 9 | 22 | 10 | 31.25% | 57.29% |
| K-Nearest Neighbors | [[40, 14], [17, 15]] | 14 | 17 | 15 | 46.88% | 60.47% |

Positive class is At-Risk; matrices are [[TN,FP],[FN,TP]]. KNN detects 15/32 genuine OOF At-Risk students and misses 17. Its pooled recall is 46.88%, rather than the mean-fold 58.17%; its pooled BA is 60.47%, rather than 65.30%. These are different aggregations of the same saved predictions, not conflicting datasets.

KNN and Random Forest both detect 15 positives and miss 17; KNN makes 14 false positives versus Random Forest’s 15. The 16.67-percentage-point mean-recall advantage over Random Forest must not be described as detecting more total At-Risk students in the pooled development cohort. The models distribute their successes differently across unequal-positive folds.

## 6. Fold stability and minority-case influence

| Baseline | Recall SD (pp) | Recall range | Zero-recall folds | 100%-recall folds | BA SD (pp) |
|---|---|---|---|---|---|
| Logistic Regression | 30.38 | 0.00–100.00% | 3 | 1 | 14.86 |
| Decision Tree | 32.51 | 0.00–100.00% | 6 | 1 | 18.34 |
| Random Forest | 33.02 | 0.00–100.00% | 3 | 1 | 18.34 |
| Gradient Boosting | 33.18 | 0.00–100.00% | 4 | 1 | 20.97 |
| Support Vector Machine | 36.42 | 0.00–100.00% | 3 | 2 | 16.67 |
| K-Nearest Neighbors | 38.17 | 0.00–100.00% | 2 | 3 | 18.65 |

| Fold | Validation n | Validation At-Risk | Logistic Regression | Decision Tree | Random Forest | Gradient Boosting | Support Vector Machine | K-Nearest Neighbors |
|---|---|---|---|---|---|---|---|---|
| 1 | 9 | 3 | 0.00% | 0.00% | 0.00% | 0.00% | 0.00% | 0.00% |
| 2 | 9 | 4 | 25.00% | 25.00% | 50.00% | 50.00% | 0.00% | 75.00% |
| 3 | 9 | 1 | 0.00% | 0.00% | 0.00% | 0.00% | 0.00% | 100.00% |
| 4 | 9 | 2 | 50.00% | 0.00% | 50.00% | 50.00% | 50.00% | 50.00% |
| 5 | 9 | 4 | 25.00% | 0.00% | 25.00% | 0.00% | 25.00% | 0.00% |
| 6 | 9 | 5 | 20.00% | 0.00% | 60.00% | 60.00% | 40.00% | 60.00% |
| 7 | 8 | 6 | 16.67% | 33.33% | 50.00% | 50.00% | 16.67% | 16.67% |
| 8 | 8 | 1 | 100.00% | 100.00% | 100.00% | 100.00% | 100.00% | 100.00% |
| 9 | 8 | 1 | 0.00% | 0.00% | 0.00% | 0.00% | 100.00% | 100.00% |
| 10 | 8 | 5 | 60.00% | 60.00% | 80.00% | 60.00% | 60.00% | 80.00% |

KNN has the largest recall SD of these baselines (38.17 percentage points), and BA SD of 18.65 points. It has zero recall in folds 1 and 5 and detects only one of six positives in fold 7. In folds 3, 8 and 9, each containing one positive, it records 100% recall: those three singleton folds contribute 30 percentage points to its unweighted mean. One classification change in such a fold changes fold recall by 100 points and the ten-fold mean by 10 points.

This makes the KNN choice conditional on the stated metric emphasis, not proof of reliable minority detection. Training folds overlap, so neither these SDs nor informal fold-win counts are independent significance evidence. All ten folds remain included; no seed/fold removal or favorable subset was selected.

## 7. Selected baseline versus the operational SVM

| Role | Configuration | Consequence of this report |
|---|---|---|
| Selected six-algorithm baseline research classifier | KNN: n_neighbors=5, weights=uniform, p=2; no resampling or class weighting | Chapter 4 baseline comparison result only |
| Baseline SVM in this comparison | RBF SVC: C=1, gamma=scale, class_weight=None; no sampler | Not selected by recall/BA emphasis; no borrowed SMOTE performance |
| Historical frozen/local deployed-candidate reference | SVM + SMOTE: C=1, gamma=auto; historical five-fold model package | Unchanged; no registration, replacement or configuration edits |

The original five-fold final candidate is a different pipeline and evidence scope. The earlier ten-fold tuned SVM and imbalance-strategy conclusions also answer a broader question; none is silently substituted into this baseline-only ranking. This report’s baseline designation does not authorize deploying KNN or erasing earlier results.

## 8. Chapter 4-ready interpretation

Among the six original unweighted baseline classifiers evaluated on the same ten grouped OOP development folds, K-Nearest Neighbors (k=5, uniform weights, Minkowski p=2) was identified as the most suitable baseline for the requested recall and balanced-accuracy emphasis. It recorded mean recall of 58.17% (population SD 38.17 percentage points), balanced accuracy of 65.30% (SD 18.65 points), F1-score of 0.447, accuracy of 63.61%, precision of 46.67%, specificity of 72.43% and ROC-AUC of 0.643. However, it missed 17 of 32 genuine out-of-fold At-Risk students and showed substantial fold variability. Logistic Regression offered higher specificity and baseline SVM higher ROC-AUC. The selection is restricted to these fixed baseline pipelines and the research-defined OOP endpoint; it does not establish statistical superiority, generalization to other subjects, causal effects or a replacement for the deployed SVM + SMOTE model.

## 9. Limitations

- Only 108 genuine students from two OOP classes, with CV limited to 86. No external or system-wide supervised validation.
- Of 37 At-Risk labels, 36 represent verified later nonparticipation and one below-70 performance. Findings do not validate prediction of institutional failing grades.
- Strong missingness in task and reading averages, legacy duration measurements and class/opportunity/intervention differences limit interpretation even though metadata are excluded from X.
- Small 8–9-student validation folds, with 1–6 positives, produce large and uneven metric variability. Fold means and pooled genuine counts answer different aggregation questions.
- Fixed, untuned baseline settings and documented scaling differences limit claims to these six pipelines. No feature selection, model retuning, threshold changes or synthetic augmentation is performed.
- This is a post hoc descriptive selection using previously examined development results. Same-fold comparison and prior historical holdout inspection do not establish fresh independent or nested evaluation.
- No p-values, significance claims, optimality claims or deployment authorization are supplied.

## 10. Validation and source trace

Primary sources: ml/results/oop-temporal-10fold-v1/baseline/{algorithm}.metrics.json and baseline/manifest.json. Counts/partitions: fold-summary.json, split-indices.json and the SHA-bound historical labeled CSV/schema. Parameters were checked against both the baseline manifest and each individual metrics file.

All 84 saved mean/SD values were independently cross-checked against the stored ten fold scores for validation only; the displayed results remain the original saved values. Each pooled confusion matrix was checked against saved OOF classifications without generating predictions. All algorithms cover the same 86 validation students once, with zero group overlap and unchanged ten-field X. The full original ten-fold integrity inventory was verified.

saved-baseline-evidence.json contains CV-only evidence, complete exact hyperparameters, ranks, pooled matrices and comparability/stability checks. validation-and-source-hashes.json and checksums.sha256 bind the source/output evidence. No estimator was loaded/executed, no database was accessed, and no historical artifacts were overwritten.
