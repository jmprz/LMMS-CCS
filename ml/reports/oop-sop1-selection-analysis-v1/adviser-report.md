# SOP 1: provisional algorithm and imbalance-strategy selection



**Read-only analysis of frozen genuine OOP ten-fold evidence. Proposed selection framework requires adviser approval.**



## Provisional conclusion



**SVM with random oversampling (RBF, C=1, gamma=scale) is the provisional recall-first candidate**, conditional on adviser

acceptance of its false-positive burden. It has the highest recorded fold-mean recall among the 22 documented algorithm/strategy

comparisons and the twelve bounded SVM search configurations: 75.50%, with F1 0.503 and balanced accuracy 65.23%.

Its precision is 45.14% and specificity 54.96%; these safeguards prevent presenting recall alone as sufficient evidence.

This is a reasoned provisional choice, not an approved deterministic selection, statistical-superiority finding or deployment decision.

The framework gives no acceptable precision/specificity floor, trade-off weight or similarity band; none is invented here.

If those safeguards are judged unacceptable, a final candidate cannot be approved merely by choosing the largest recall.



The numerical recall lead over selected SMOTE SVM is only 0.83 percentage points, driven entirely by two folds.

Both detect 21 of 32 genuine OOF At-Risk students; SMOTE makes two fewer false-positive classifications.

Keep selected SMOTE SVM as a close alternative, and balanced-weight SVM as the main non-resampling comparator.

KNN with random oversampling has the largest mean balanced accuracy among the 22 untuned comparisons (67.70%),

but lower recall (69.83%). There is no candidate that is best on every criterion.



## 1. Population, scope and decision framework



108 genuine labeled OOP students (37 At-Risk/71 Not At-Risk), with an unchanged 86-person development pool

(32/54) and historical 22-person holdout (5/17). Only saved development-CV results enter this analysis.

No holdout metrics are extracted into the analysis evidence package, tabulated or used in selection.

The 10 frozen numerical predictors, labels, seed 42, temporal cutoff and saved grouped partitions remain unchanged.

Each fold has 77–78 genuine fitting students and 8–9 genuine validation students. Resampling is training-only.

Random oversampling duplicates training observations; SMOTE interpolates training vectors. Neither adds genuine students.

System-wide clustering, the 455-row unlabeled dataset and hypothetical system-wide simulations are excluded from primary evidence.



| Role | Proposed metrics | How used here |
|---|---|---|
| Primary | Recall/sensitivity | Find high-recall candidates; do not equate tiny numerical leads with reliable superiority |
| Secondary | F1 and balanced accuracy | Examine positive-class usefulness and performance across both labels |
| Safeguards | Precision and specificity | Expose false alerts; no invented acceptance threshold |
| Supporting | ROC-AUC and accuracy | Report ranking and overall correctness, not substitutes for recall |
| Reliability | Population SD, per-fold cases, pooled OOF confusion matrices | Inspect instability and influence; not a significance test |



## 2. Complete six-algorithm baseline



All metric tables below show **recorded mean ± population SD across ten folds**. Recall, balanced accuracy, precision,

specificity and accuracy are percentages, with SD in percentage points. F1/AUC remain on 0–1 scales.

Formatting rounds displays only; exact saved values are retained in evidence.json. SD uses ddof=0, not a confidence interval.



| Candidate | Recall | F1 | Balanced accuracy | Precision | Specificity | ROC-AUC | Accuracy |
|---|---|---|---|---|---|---|---|
| decision_tree | 21.83 ± 32.51 | 0.194 ± 0.250 | 45.79 ± 18.34 | 22.50 ± 29.36 | 69.75 ± 19.31 | 0.490 ± 0.252 | 51.25 ± 13.26 |
| gradient_boosting | 37.00 ± 33.18 | 0.336 ± 0.289 | 49.46 ± 20.97 | 36.00 ± 34.48 | 61.92 ± 25.28 | 0.457 ± 0.312 | 55.69 ± 14.35 |
| knn | 58.17 ± 38.17 | 0.447 ± 0.277 | 65.30 ± 18.65 | 46.67 ± 33.16 | 72.43 ± 15.55 | 0.643 ± 0.228 | 63.61 ± 18.49 |
| logistic_regression | 29.67 ± 30.38 | 0.297 ± 0.232 | 57.23 ± 14.86 | 47.50 ± 39.45 | 84.79 ± 18.03 | 0.571 ± 0.255 | 63.89 ± 15.97 |
| random_forest | 41.50 ± 33.02 | 0.405 ± 0.298 | 56.59 ± 18.34 | 48.00 ± 38.22 | 71.68 ± 17.17 | 0.575 ± 0.292 | 62.64 ± 12.61 |
| svm | 39.17 ± 36.42 | 0.349 ± 0.270 | 60.22 ± 16.67 | 44.50 ± 37.04 | 81.27 ± 20.32 | 0.734 ± 0.202 | 63.61 ± 17.99 |



Baseline KNN has the largest baseline mean recall and balanced accuracy, whereas baseline SVM has higher AUC.

The baseline comparison alone does not answer which imbalance strategy is most appropriate.



## 3. Complete documented imbalance comparison: 22 supported combinations



none = no weighting/resampling; class_weight = balanced class weights; random_over = random duplication of training rows;

smote = experimental imbalanced-learn SMOTE, five neighbors. All are untuned baseline model parameters.

Balanced class weighting is not supported in this experiment for Gradient Boosting or KNN: these combinations were not

silently substituted, omitted after failure or assigned fabricated results. Tree+SMOTE historically adds genuine-training-fitted

scaling for neighbor distances; this preprocessing exception limits attributing all tree differences solely to sampling.



| Candidate | Recall | F1 | Balanced accuracy | Precision | Specificity | ROC-AUC | Accuracy |
|---|---|---|---|---|---|---|---|
| decision_tree__class_weight | 37.50 ± 32.96 | 0.351 ± 0.272 | 50.88 ± 20.08 | 38.00 ± 29.61 | 64.26 ± 13.90 | 0.501 ± 0.235 | 56.11 ± 15.15 |
| decision_tree__none | 21.83 ± 32.51 | 0.194 ± 0.250 | 45.79 ± 18.34 | 22.50 ± 29.36 | 69.75 ± 19.31 | 0.490 ± 0.252 | 51.25 ± 13.26 |
| decision_tree__random_over | 32.33 ± 36.27 | 0.297 ± 0.322 | 51.67 ± 20.41 | 33.33 ± 37.45 | 71.00 ± 16.30 | 0.530 ± 0.255 | 57.92 ± 14.15 |
| decision_tree__smote | 41.33 ± 34.32 | 0.340 ± 0.201 | 53.50 ± 19.87 | 42.83 ± 30.57 | 65.67 ± 17.63 | 0.611 ± 0.256 | 53.47 ± 14.65 |
| gradient_boosting__none | 37.00 ± 33.18 | 0.336 ± 0.289 | 49.46 ± 20.97 | 36.00 ± 34.48 | 61.92 ± 25.28 | 0.457 ± 0.312 | 55.69 ± 14.35 |
| gradient_boosting__random_over | 44.83 ± 35.31 | 0.417 ± 0.315 | 53.21 ± 20.93 | 45.98 ± 38.21 | 61.58 ± 26.78 | 0.475 ± 0.315 | 60.42 ± 15.54 |
| gradient_boosting__smote | 41.50 ± 33.02 | 0.383 ± 0.284 | 50.99 ± 22.97 | 40.67 ± 32.69 | 60.49 ± 25.11 | 0.488 ± 0.334 | 56.94 ± 15.81 |
| knn__none | 58.17 ± 38.17 | 0.447 ± 0.277 | 65.30 ± 18.65 | 46.67 ± 33.16 | 72.43 ± 15.55 | 0.643 ± 0.228 | 63.61 ± 18.49 |
| knn__random_over | 69.83 ± 36.01 | 0.496 ± 0.242 | 67.70 ± 18.27 | 45.71 ± 24.44 | 65.57 ± 16.10 | 0.637 ± 0.180 | 62.22 ± 19.60 |
| knn__smote | 70.17 ± 38.04 | 0.483 ± 0.270 | 67.44 ± 19.39 | 44.17 ± 26.53 | 64.71 ± 12.75 | 0.645 ± 0.229 | 62.36 ± 18.09 |
| logistic_regression__class_weight | 57.17 ± 38.24 | 0.402 ± 0.282 | 54.85 ± 20.87 | 35.98 ± 26.82 | 52.54 ± 20.82 | 0.576 ± 0.261 | 55.42 ± 17.06 |
| logistic_regression__none | 29.67 ± 30.38 | 0.297 ± 0.232 | 57.23 ± 14.86 | 47.50 ± 39.45 | 84.79 ± 18.03 | 0.571 ± 0.255 | 63.89 ± 15.97 |
| logistic_regression__random_over | 49.67 ± 42.73 | 0.371 ± 0.311 | 51.10 ± 24.02 | 33.81 ± 28.10 | 52.54 ± 20.82 | 0.576 ± 0.257 | 54.17 ± 18.53 |
| logistic_regression__smote | 71.00 ± 34.55 | 0.474 ± 0.237 | 62.77 ± 18.69 | 42.14 ± 25.36 | 54.54 ± 23.24 | 0.557 ± 0.251 | 58.89 ± 14.13 |
| random_forest__class_weight | 41.50 ± 33.02 | 0.405 ± 0.298 | 56.59 ± 18.34 | 48.00 ± 38.22 | 71.68 ± 17.17 | 0.583 ± 0.264 | 62.64 ± 12.61 |
| random_forest__none | 41.50 ± 33.02 | 0.405 ± 0.298 | 56.59 ± 18.34 | 48.00 ± 38.22 | 71.68 ± 17.17 | 0.575 ± 0.292 | 62.64 ± 12.61 |
| random_forest__random_over | 53.50 ± 36.20 | 0.440 ± 0.275 | 58.92 ± 19.13 | 47.14 ± 35.89 | 64.35 ± 21.88 | 0.587 ± 0.216 | 61.53 ± 15.34 |
| random_forest__smote | 54.00 ± 32.92 | 0.469 ± 0.266 | 62.84 ± 17.30 | 52.17 ± 36.06 | 71.68 ± 17.17 | 0.603 ± 0.289 | 64.86 ± 12.14 |
| svm__class_weight | 72.17 ± 35.67 | 0.470 ± 0.243 | 64.57 ± 16.72 | 41.14 ± 23.50 | 56.96 ± 11.89 | 0.694 ± 0.223 | 59.03 ± 15.03 |
| svm__none | 39.17 ± 36.42 | 0.349 ± 0.270 | 60.22 ± 16.67 | 44.50 ± 37.04 | 81.27 ± 20.32 | 0.734 ± 0.202 | 63.61 ± 17.99 |
| svm__random_over | 75.50 ± 29.85 | 0.503 ± 0.184 | 65.23 ± 15.32 | 45.14 ± 18.64 | 54.96 ± 12.85 | 0.619 ± 0.230 | 59.03 ± 15.03 |
| svm__smote | 74.67 ± 36.64 | 0.492 ± 0.268 | 66.82 ± 18.39 | 43.14 ± 25.77 | 58.96 ± 13.76 | 0.647 ± 0.282 | 61.25 ± 17.44 |



The six none rows duplicate the baseline section for comparison; they are not independent experiments or new participants.

SVM random_over also has the highest mean F1 among these 22 comparisons. KNN random_over has higher balanced accuracy

and specificity, while SVM SMOTE has slightly lower recall/F1 but better specificity and supporting AUC after tuning.



## 4. Selected tuned SVM configurations — separate from baseline SVM



| Evidence | C | Gamma | Treatment | Interpretation |
|---|---|---|---|---|
| Baseline SVM and untuned imbalance SVM | 1 | scale | none / weights / random_over / SMOTE | No C/gamma search in these 22 rows |
| Previously selected weighted SVM | 1 | scale | balanced weights | Selected within the historical weighted-strategy search; same parameters as untuned weighted SVM |
| Previously selected experimental SMOTE SVM | 2 | scale | SMOTE k=5 | Distinct tuned configuration; not baseline SVM |
| Historical five-fold deployed-candidate package | 1 | auto | SMOTE | Not selected, replaced or evaluated anew here |



| Candidate | Recall | F1 | Balanced accuracy | Precision | Specificity | ROC-AUC | Accuracy |
|---|---|---|---|---|---|---|---|
| Selected weighted SVM C=1 gamma=scale | 72.17 ± 35.67 | 0.470 ± 0.243 | 64.57 ± 16.72 | 41.14 ± 23.50 | 56.96 ± 11.89 | 0.694 ± 0.223 | 59.03 ± 15.03 |
| Selected SMOTE SVM C=2 gamma=scale | 74.67 ± 36.64 | 0.492 ± 0.268 | 66.82 ± 18.39 | 43.14 ± 25.77 | 58.96 ± 13.76 | 0.678 ± 0.203 | 61.25 ± 17.44 |



Selected SMOTE C=2 and untuned SMOTE C=1 have identical recorded fold classifications and six non-AUC metrics.

Their decision-score rankings differ: CV AUC is 0.678 versus 0.647. Do not treat the tuned model as an independent replication.

All twelve bounded configurations are listed in the appendix; none has mean recall above SVM random_over.



## 5. Highest-recall candidates and trade-offs



| Candidate | Recall | F1 | Balanced accuracy | Precision | Specificity | ROC-AUC | Accuracy |
|---|---|---|---|---|---|---|---|
| svm__random_over | 75.50 ± 29.85 | 0.503 ± 0.184 | 65.23 ± 15.32 | 45.14 ± 18.64 | 54.96 ± 12.85 | 0.619 ± 0.230 | 59.03 ± 15.03 |
| svm__smote | 74.67 ± 36.64 | 0.492 ± 0.268 | 66.82 ± 18.39 | 43.14 ± 25.77 | 58.96 ± 13.76 | 0.647 ± 0.282 | 61.25 ± 17.44 |
| svm__class_weight | 72.17 ± 35.67 | 0.470 ± 0.243 | 64.57 ± 16.72 | 41.14 ± 23.50 | 56.96 ± 11.89 | 0.694 ± 0.223 | 59.03 ± 15.03 |
| logistic_regression__smote | 71.00 ± 34.55 | 0.474 ± 0.237 | 62.77 ± 18.69 | 42.14 ± 25.36 | 54.54 ± 23.24 | 0.557 ± 0.251 | 58.89 ± 14.13 |
| knn__smote | 70.17 ± 38.04 | 0.483 ± 0.270 | 67.44 ± 19.39 | 44.17 ± 26.53 | 64.71 ± 12.75 | 0.645 ± 0.229 | 62.36 ± 18.09 |
| knn__random_over | 69.83 ± 36.01 | 0.496 ± 0.242 | 67.70 ± 18.27 | 45.71 ± 24.44 | 65.57 ± 16.10 | 0.637 ± 0.180 | 62.22 ± 19.60 |



Under a literal recall-first interpretation, SVM random_over leads and has a lower recall SD (29.85 percentage points)

than selected SMOTE (36.64) and balanced weights (35.67). These differences do not establish statistical superiority.

SMOTE improves specificity by about four percentage points relative to random_over and has higher mean BA and tuned AUC.

Weighted SVM avoids both duplicated and interpolated training samples, with recall 72.17%, F1 0.470, BA 64.57%,

precision 41.14% and specificity 56.96%. Choosing it for simplicity would be a research preference, not the maximum-recall result.



## 6. Fold composition and consistency



| Fold | Genuine fit | Validation | Validation At-Risk | Validation Not At-Risk | Student overlap |
|---|---|---|---|---|---|
| 1 | 77 | 9 | 3 | 6 | 0 |
| 2 | 77 | 9 | 4 | 5 | 0 |
| 3 | 77 | 9 | 1 | 8 | 0 |
| 4 | 77 | 9 | 2 | 7 | 0 |
| 5 | 77 | 9 | 4 | 5 | 0 |
| 6 | 77 | 9 | 5 | 4 | 0 |
| 7 | 78 | 8 | 6 | 2 | 0 |
| 8 | 78 | 8 | 1 | 7 | 0 |
| 9 | 78 | 8 | 1 | 7 | 0 |
| 10 | 78 | 8 | 5 | 3 | 0 |



Validation has only 1–6 At-Risk students. Folds 3, 8 and 9 have one positive each: one changed classification changes

that fold’s recall by 100 percentage points and the ten-fold unweighted mean by 10 percentage points.

All three highlighted SVM variants obtain 100% recall in those singleton-positive folds. This alone supplies 30 percentage

points to each unweighted mean. In fold 7 they detect only one of six positive students (16.67% recall): substantial weakness

is hidden by a single headline mean. This is why pooled OOF counts and fold means must both remain visible.



| Fold | ROS recall | Selected SMOTE recall | Weighted recall | ROS F1 | Selected SMOTE F1 | ROS BA | Selected SMOTE BA |
|---|---|---|---|---|---|---|---|
| 1 | 33.33% | 0.00% | 0.00% | 0.400 | 0.000 | 58.33% | 41.67% |
| 2 | 75.00% | 100.00% | 75.00% | 0.600 | 0.889 | 57.50% | 90.00% |
| 3 | 100.00% | 100.00% | 100.00% | 0.400 | 0.400 | 81.25% | 81.25% |
| 4 | 100.00% | 100.00% | 100.00% | 0.571 | 0.571 | 78.57% | 78.57% |
| 5 | 50.00% | 50.00% | 50.00% | 0.444 | 0.444 | 45.00% | 45.00% |
| 6 | 100.00% | 100.00% | 100.00% | 0.833 | 0.833 | 75.00% | 75.00% |
| 7 | 16.67% | 16.67% | 16.67% | 0.250 | 0.250 | 33.33% | 33.33% |
| 8 | 100.00% | 100.00% | 100.00% | 0.400 | 0.400 | 78.57% | 78.57% |
| 9 | 100.00% | 100.00% | 100.00% | 0.333 | 0.333 | 71.43% | 71.43% |
| 10 | 80.00% | 80.00% | 80.00% | 0.800 | 0.800 | 73.33% | 73.33% |



### Is the apparent recall advantage driven by a small number of folds?



**Yes.** ROS and selected SMOTE have equal recall in eight folds. Fold 1 favors ROS (33.33% vs 0%);

fold 2 favors SMOTE (75% vs 100%). Their contributions to the overall ROS-minus-SMOTE mean difference are

+3.33 and −2.50 percentage points, respectively: net +0.83 points. All other folds contribute zero.

A descriptive leave-one-fold influence check reverses the recall ordering if fold 1 is omitted; omitting fold 2

instead favors ROS more. This is arithmetic on saved fold recalls, not rerunning CV or a new validation estimate.

No statistical test, new confidence interval or claim that the folds are independent is made.



## 7. Pooled genuine out-of-fold confusion matrices



Each matrix is copied from saved pooled_oof_metrics. Order is **[[TN, FP], [FN, TP]]**, positive class At-Risk.

All matrices cover the same 86 genuine development students (54 Not At-Risk, 32 At-Risk), with zero synthetic validation rows.

Pooled metrics count people together; fold means weight folds equally. Neither replaces the other.

Pooled ROC-AUC remains unavailable across separately fitted score scales; no unavailable result is converted to zero.



| Untuned candidate | Saved OOF matrix | Saved pooled recall | Saved pooled precision | Saved pooled specificity |
|---|---|---|---|---|
| decision_tree__class_weight | [[35, 19], [19, 13]] | 40.62% | 40.62% | 64.81% |
| decision_tree__none | [[37, 17], [25, 7]] | 21.88% | 29.17% | 68.52% |
| decision_tree__random_over | [[38, 16], [20, 12]] | 37.50% | 42.86% | 70.37% |
| decision_tree__smote | [[35, 19], [21, 11]] | 34.38% | 36.67% | 64.81% |
| gradient_boosting__none | [[35, 19], [19, 13]] | 40.62% | 40.62% | 64.81% |
| gradient_boosting__random_over | [[35, 19], [15, 17]] | 53.12% | 47.22% | 64.81% |
| gradient_boosting__smote | [[34, 20], [17, 15]] | 46.88% | 42.86% | 62.96% |
| knn__none | [[40, 14], [17, 15]] | 46.88% | 51.72% | 74.07% |
| knn__random_over | [[36, 18], [14, 18]] | 56.25% | 50.00% | 66.67% |
| knn__smote | [[35, 19], [13, 19]] | 59.38% | 50.00% | 64.81% |
| logistic_regression__class_weight | [[30, 24], [14, 18]] | 56.25% | 42.86% | 55.56% |
| logistic_regression__none | [[46, 8], [23, 9]] | 28.12% | 52.94% | 85.19% |
| logistic_regression__random_over | [[30, 24], [15, 17]] | 53.12% | 41.46% | 55.56% |
| logistic_regression__smote | [[31, 23], [12, 20]] | 62.50% | 46.51% | 57.41% |
| random_forest__class_weight | [[39, 15], [17, 15]] | 46.88% | 50.00% | 72.22% |
| random_forest__none | [[39, 15], [17, 15]] | 46.88% | 50.00% | 72.22% |
| random_forest__random_over | [[36, 18], [15, 17]] | 53.12% | 48.57% | 66.67% |
| random_forest__smote | [[39, 15], [15, 17]] | 53.12% | 53.12% | 72.22% |
| svm__class_weight | [[31, 23], [12, 20]] | 62.50% | 46.51% | 57.41% |
| svm__none | [[45, 9], [22, 10]] | 31.25% | 52.63% | 83.33% |
| svm__random_over | [[30, 24], [11, 21]] | 65.62% | 46.67% | 55.56% |
| svm__smote | [[32, 22], [11, 21]] | 65.62% | 48.84% | 59.26% |



| Selected tuned SVM | Saved OOF matrix | Saved pooled recall | Saved pooled precision | Saved pooled specificity |
|---|---|---|---|---|
| class_weight | [[31, 23], [12, 20]] | 62.50% | 46.51% | 57.41% |
| smote | [[32, 22], [11, 21]] | 65.62% | 48.84% | 59.26% |



ROS and selected SMOTE both have 21 true positives and 11 false negatives: **pooled recall is 65.63% for both**,

despite fold-average recalls of 75.50% and 74.67%. ROS has 24 false positives versus SMOTE’s 22.

KNN random_over has 18 true positives, 14 false negatives and 18 false positives. These counts expose the practical

trade-off between missed At-Risk students and additional support alerts; they are not institutional failing-grade counts.



## 8. Relationship to the retained historical selection policy



The saved policy orders recall, F1, BA, AUC and specificity, uses a same-strategy specificity guard (no more than

0.05 below that strategy’s untuned mean), a 0.02 practical-similarity band, stability comparisons and then smaller C /

gamma=scale tie-breaks. It selected **within** weighted-SVM and SMOTE-SVM searches. It explicitly records

final_thesis_model_selection=false: no original global winner across all 22 strategies was approved there.

The new framework agrees with its recall/F1/BA emphasis and training-only information boundary. It does not explicitly

retain numerical bands, the specificity guard or all tie-breaks, and it expands the comparison to algorithm/strategy selection.

**SVM random_over is therefore a new provisional global recommendation, not a historical-policy result or silent replacement.**

Its recall lead over SMOTE is inside the historical 0.02 similarity band; strict “largest recall wins” is not equivalent to

the retained rule. That rule was not approved for global cross-strategy ranking, so it is not mechanically extended here.

The selected weighted/SMOTE configurations remain unchanged. The historical five-fold final model is also unchanged.



### Required adviser decisions



- Approve the proposed global metric ordering and how near-ties should be handled before designating a thesis candidate.

- Decide whether the observed precision/specificity and false-alert burden are acceptable; no cutoff is invented here.

- Review ROS versus SMOTE versus the non-resampling weighted comparator, including SMOTE’s pending methodological approval.

- Acknowledge that this is post hoc selection on previously examined folds; it is not independent confirmation.

- Authorize any future candidate packaging or deployment separately. This report authorizes neither.



## 9. Supplementary augmentation is not primary SOP 1 evidence



The separate oop-synthetic-augmentation-10fold-exploratory-v1 experiment uses 86 genuine development students plus

custom interpolated training vectors. It is useful as sensitivity analysis but is excluded from candidate ranking here.

Its custom generator, fixed ratios and labels inherited under an assumption differ from the original imbalanced-learn

SMOTE comparison. The 455-record hypothetical feature simulation has no approved complete target column and provides

no primary supervised-performance evidence. Neither adds genuine labeled students to this SOP 1 analysis.



## 10. Thesis-ready SOP 1 interpretation



“Using the frozen ten-fold student-group-aware validation of 86 genuine OOP development students, SVM with random

oversampling was identified as a provisional recall-first candidate under the proposed SOP 1 framework. It achieved mean

recall of 75.50% (population SD 29.85 percentage points), F1 of 0.503 and balanced accuracy of 65.23%. Precision of

45.14% and specificity of 54.96% indicate a substantial false-positive trade-off. Its 0.83-percentage-point recall lead

over selected SMOTE SVM was confined to two folds; both identified 21 of 32 genuine out-of-fold At-Risk students.

Consequently, the analysis supports a candidate for adviser review rather than statistical superiority or deployment.

The endpoint predominantly represents verified later nonparticipation, not validated prediction of institutional failing grades.”



## 11. Limitations



- Only 108 genuine students from two OOP classes; CV uses 86, with no system-wide or external validation.

- 36 of 37 At-Risk labels reflect later nonparticipation; only one reflects below-70 performance.

- Small and unequal positive counts amplify unweighted fold-average recall. Training partitions overlap; fold SD is descriptive.

- Same folds were used for tuning, reporting and this post hoc proposed selection. No nested CV or independent superiority test.

- Many comparisons increase optimism; a small numerical lead is not evidence of generalization.

- Historical holdout was previously inspected. It was not used in this analysis and cannot become a fresh independent test.

- Missing task/reading evidence, legacy engagement measurement and subject/intervention opportunity differences limit interpretation.

- ROS repeats observations rather than information; SMOTE creates potentially fractional or implausible vectors.

- No new thresholds, model fits, labels, database access, deployment changes or new evaluation predictions.



## Appendix: all twelve recorded bounded SVM configurations



| Candidate | Recall | F1 | Balanced accuracy | Precision | Specificity | ROC-AUC | Accuracy |
|---|---|---|---|---|---|---|---|
| class_weight C=0.5 gamma=scale | 72.17 ± 35.67 | 0.458 ± 0.241 | 62.85 ± 16.61 | 39.81 ± 23.20 | 53.54 ± 14.77 | 0.702 ± 0.182 | 56.67 ± 15.93 |
| class_weight C=0.5 gamma=auto | 72.17 ± 35.67 | 0.458 ± 0.241 | 62.85 ± 16.61 | 39.81 ± 23.20 | 53.54 ± 14.77 | 0.702 ± 0.182 | 56.67 ± 15.93 |
| class_weight C=1.0 gamma=scale | 72.17 ± 35.67 | 0.470 ± 0.243 | 64.57 ± 16.72 | 41.14 ± 23.50 | 56.96 ± 11.89 | 0.694 ± 0.223 | 59.03 ± 15.03 |
| class_weight C=1.0 gamma=auto | 72.17 ± 35.67 | 0.470 ± 0.243 | 64.57 ± 16.72 | 41.14 ± 23.50 | 56.96 ± 11.89 | 0.694 ± 0.223 | 59.03 ± 15.03 |
| class_weight C=2.0 gamma=scale | 72.17 ± 35.67 | 0.470 ± 0.243 | 64.57 ± 16.72 | 41.14 ± 23.50 | 56.96 ± 11.89 | 0.660 ± 0.195 | 59.03 ± 15.03 |
| class_weight C=2.0 gamma=auto | 72.17 ± 35.67 | 0.470 ± 0.243 | 64.57 ± 16.72 | 41.14 ± 23.50 | 56.96 ± 11.89 | 0.660 ± 0.195 | 59.03 ± 15.03 |
| smote C=0.5 gamma=scale | 72.17 ± 39.02 | 0.464 ± 0.266 | 64.57 ± 19.16 | 40.31 ± 24.64 | 56.96 ± 11.89 | 0.710 ± 0.230 | 59.03 ± 17.32 |
| smote C=0.5 gamma=auto | 72.17 ± 39.02 | 0.464 ± 0.266 | 64.57 ± 19.16 | 40.31 ± 24.64 | 56.96 ± 11.89 | 0.724 ± 0.224 | 59.03 ± 17.32 |
| smote C=1.0 gamma=scale | 74.67 ± 36.64 | 0.492 ± 0.268 | 66.82 ± 18.39 | 43.14 ± 25.77 | 58.96 ± 13.76 | 0.647 ± 0.282 | 61.25 ± 17.44 |
| smote C=1.0 gamma=auto | 74.67 ± 36.64 | 0.492 ± 0.268 | 66.82 ± 18.39 | 43.14 ± 25.77 | 58.96 ± 13.76 | 0.665 ± 0.292 | 61.25 ± 17.44 |
| smote C=2.0 gamma=scale | 74.67 ± 36.64 | 0.492 ± 0.268 | 66.82 ± 18.39 | 43.14 ± 25.77 | 58.96 ± 13.76 | 0.678 ± 0.203 | 61.25 ± 17.44 |
| smote C=2.0 gamma=auto | 74.67 ± 36.64 | 0.492 ± 0.268 | 66.82 ± 18.39 | 43.14 ± 25.77 | 58.96 ± 13.76 | 0.693 ± 0.225 | 61.25 ± 17.44 |



These are saved training-CV search results, not a new search. They do not supply twelve independent replications.

No search configuration has mean recall exceeding the random-over baseline SVM.



## Source trace and integrity



Baseline: ml/results/oop-temporal-10fold-v1/baseline/*.metrics.json.

Imbalance: ml/results/oop-temporal-10fold-v1/imbalance/*.metrics.json (22 supported combinations).

Selected tuned SVM: ml/results/oop-temporal-10fold-v1/svm-tuning/{class_weight,smote}.metrics.json.

Bounded grid: svm-tuning/cv-search-results.json. Policy and selections: selection-policy.json and selected-configurations.json.

Counts: fold-summary.json; labels/partition scope: class-distribution.csv, manifest.json and split-indices.json.

Tables use cv_mean_metrics, cv_std_metrics, cv[].metrics and pooled_oof_metrics only. No holdout_metrics are used.

evidence.json retains the source-bound CV-only records and descriptive paired-fold differences; validation.json and

checksums.sha256 document consistency and source/output hashes.
