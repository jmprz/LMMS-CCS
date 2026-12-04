# SOP 1 final decision matrix — for adviser approval



**Two proposed policies, not two new experiments. No final methodology or deployment is approved by this report.**

Source: the completed SOP 1 selection analysis and frozen genuine OOP ten-fold results. No retraining, new predictions

or holdout-based selection. This is not supervised training on the 455 system-wide records.



## 1. Candidate identity and exact parameters



| Setting | SVM + Random Oversampling | Selected SVM + SMOTE | Selected Class-Weighted SVM |
|---|---|---|---|
| Model | RBF SVC; C=1; gamma=scale | RBF SVC; C=2; gamma=scale | RBF SVC; C=1; gamma=scale |
| class_weight | None | None | balanced |
| Training treatment | RandomOverSampler; sampling_strategy=auto; random_state=42; shrinkage=None | SMOTE; sampling_strategy=auto; k_neighbors=5; random_state=42 | No sampler; inverse-frequency balanced weights calculated from each genuine training fold |
| Configuration provenance | Untuned SVM imbalance comparison | Selected within the frozen bounded SMOTE-SVM search | Selected within the frozen bounded weighted-SVM search |
| Special strategy approval status | No separate pending strategy restriction identified; adopting it as final methodology requires adviser approval | Explicitly experimental; SMOTE final-methodology approval remains pending | No separate pending strategy restriction identified; adopting it as final methodology requires adviser approval |
| What is added | Duplicated training observations, not new people | Interpolated training vectors, not observed students/outcomes | No duplicated or interpolated training rows |



All remaining SVC hyperparameters are identical and copied exactly below. Together with the candidate-specific C and

class_weight entries above, this is the complete recorded SVC configuration (cache_size is MB):



```json

{
  "break_ties": false,
  "cache_size": 200,
  "coef0": 0.0,
  "decision_function_shape": "ovr",
  "degree": 3,
  "gamma": "scale",
  "kernel": "rbf",
  "max_iter": -1,
  "probability": false,
  "random_state": 42,
  "shrinking": true,
  "tol": 0.001,
  "verbose": false
}

```



All use genuine-training-fold median imputation followed by genuine-training-fold StandardScaler, with treatment applied

only to the training partition after preprocessing. No probabilities are calibrated; AUC uses SVM decision scores.

The scalar value gamma=scale is recalculated by SVC from its actual fit matrix; oversampling can affect that fitted value.

These are configuration comparisons, not an isolated causal test of a single sampling operation.



## 2. Seven metrics: recorded ten-fold mean ± population SD



CV uses the same **86 genuine development students** from the 108-person OOP cohort, with 77–78 genuine training

and 8–9 genuine validation students per fold. The historical 22-person holdout is excluded from this decision.

Percentage metrics below show mean percent ± SD in percentage points; F1 and AUC use 0–1 units.

All seven means and SDs are copied from saved artifacts. SD uses ddof=0 and is not a confidence interval.



| Metric | SVM + Random Oversampling | Selected SVM + SMOTE | Selected Class-Weighted SVM |
|---|---|---|---|
| Accuracy | 59.03 ± 15.03 | 61.25 ± 17.44 | 59.03 ± 15.03 |
| Precision | 45.14 ± 18.64 | 43.14 ± 25.77 | 41.14 ± 23.50 |
| Recall / sensitivity | 75.50 ± 29.85 | 74.67 ± 36.64 | 72.17 ± 35.67 |
| Specificity | 54.96 ± 12.85 | 58.96 ± 13.76 | 56.96 ± 11.89 |
| F1 | 0.503 ± 0.184 | 0.492 ± 0.268 | 0.470 ± 0.243 |
| Balanced accuracy | 65.23 ± 15.32 | 66.82 ± 18.39 | 64.57 ± 16.72 |
| ROC-AUC | 0.619 ± 0.230 | 0.678 ± 0.203 | 0.694 ± 0.223 |



ROS has higher mean recall, F1 and precision, and lower recall SD. SMOTE has higher mean balanced accuracy, specificity,

accuracy and AUC than ROS, but lower mean F1/precision and greater variability. Weighted SVM has the largest mean AUC

and lowest specificity SD of these three, while avoiding resampling; its mean recall/F1/BA are lower. No candidate dominates.



## 3. Pooled genuine out-of-fold errors — separate from fold means



Matrices are **[[TN, FP], [FN, TP]]**, positive class At-Risk. They cover 86 genuine students: 54 Not At-Risk and 32 At-Risk.

Pooled counts are diagnostic evidence, not replacements for the mean-fold selection metrics. Pooled AUC remains NULL.



| Candidate | Saved pooled matrix | False positives | False negatives | True positives | Saved pooled recall | Saved pooled precision | Saved pooled specificity |
|---|---|---|---|---|---|---|---|
| SVM + Random Oversampling | [[30, 24], [11, 21]] | 24 | 11 | 21 | 65.62% | 46.67% | 55.56% |
| Selected SVM + SMOTE | [[32, 22], [11, 21]] | 22 | 11 | 21 | 65.62% | 48.84% | 59.26% |
| Selected Class-Weighted SVM | [[31, 23], [12, 20]] | 23 | 12 | 20 | 62.50% | 46.51% | 57.41% |



ROS and SMOTE each identify 21/32 positives, so both have pooled recall 65.63%, despite different unweighted fold means.

SMOTE produces 22 false positives versus ROS’s 24. This does not mean their predictions are identical for the same students.

SMOTE’s pooled precision is higher while its **mean-fold** precision is lower: pooling and averaging folds weight cases differently.

Do not substitute whichever aggregation happens to favor a preferred candidate.



## 4. Fold stability and influence



| Candidate | Recall range across saved folds | Zero-recall folds | 100%-recall folds | Recall population SD |
|---|---|---|---|---|
| SVM + Random Oversampling | 16.67%–100.00% | 0 | 5 | 29.85 pp |
| Selected SVM + SMOTE | 0.00%–100.00% | 1 | 6 | 36.64 pp |
| Selected Class-Weighted SVM | 0.00%–100.00% | 1 | 5 | 35.67 pp |



| Fold | Genuine fit | Genuine validation | Validation AR/NAR | ROS recall | SMOTE recall | Weighted recall |
|---|---|---|---|---|---|---|
| 1 | 77 | 9 | 3/6 | 33.33% | 0.00% | 0.00% |
| 2 | 77 | 9 | 4/5 | 75.00% | 100.00% | 75.00% |
| 3 | 77 | 9 | 1/8 | 100.00% | 100.00% | 100.00% |
| 4 | 77 | 9 | 2/7 | 100.00% | 100.00% | 100.00% |
| 5 | 77 | 9 | 4/5 | 50.00% | 50.00% | 50.00% |
| 6 | 77 | 9 | 5/4 | 100.00% | 100.00% | 100.00% |
| 7 | 78 | 8 | 6/2 | 16.67% | 16.67% | 16.67% |
| 8 | 78 | 8 | 1/7 | 100.00% | 100.00% | 100.00% |
| 9 | 78 | 8 | 1/7 | 100.00% | 100.00% | 100.00% |
| 10 | 78 | 8 | 5/3 | 80.00% | 80.00% | 80.00% |



ROS minus SMOTE mean recall differs by only **0.83 percentage points**, entirely from folds 1 and 2; eight folds tie.

In fold 1 ROS detects 1/3 positives and SMOTE 0/3; in fold 2 ROS detects 3/4 and SMOTE 4/4. Both have 21 total OOF

true positives. Omitting fold 1 reverses the mean-recall ordering. This is a descriptive influence check on saved fold

recalls, not a new CV estimate or significance test. No folds are excluded from the actual tables.

Folds 3, 8 and 9 each contain one At-Risk student and all three models detect that student: those three folds contribute

30 percentage points to every unweighted recall mean. Fold 7 has six At-Risk students; all three detect only one.

Each candidate is unstable in this small sample. ROS’s lower SD is descriptive and does not prove superior stability in a new cohort.



## 5. Policy decision matrix



| Proposed policy | Provisional candidate | Reason | What is conceded / unresolved |
|---|---|---|---|
| A. Strict mean-recall-first | SVM + Random Oversampling | Largest recorded mean recall: 75.50%, versus SMOTE 74.67% and weighted 72.17%; also higher mean F1/precision than SMOTE | Lower specificity and BA than SMOTE; 24 rather than 22 pooled false positives; lead depends on two folds |
| B. Recall-prioritized balanced trade-off | Selected SVM + SMOTE — conditional qualitative preference | Retains nearly the same observed recall; higher BA and specificity, with two fewer pooled false positives and the same pooled false negatives; higher AUC than ROS | Concedes ROS’s higher mean recall/F1/precision and lower SD; requires acceptance of this trade-off and pending SMOTE approval |



**Policy A is a reproducible numerical ordering for these three recorded means. Policy B is not yet a uniquely defined

mathematical rule.** No metric weights, acceptable precision/specificity limits or practical-equivalence band are supplied.

Calling the 0.83-point difference small describes its observed size; it does not establish an approved noninferiority margin.

Policy B’s SMOTE preference is a transparent adviser-review judgment favoring fewer false alerts and better balance while

retaining high recall. If the adviser instead places greater weight on mean F1, mean precision or lower variability, ROS can

remain preferable under that interpretation. Therefore B does not compel SMOTE without an explicit value judgment.

The class-weighted candidate is the principal non-resampling alternative. Its higher AUC and absence of generated/duplicated

rows may be valued, but it does not win A or the stated B interpretation. It is not silently substituted if SMOTE is unapproved.



## 6. Agreement with historical decisions and approval requirements



The frozen policy selected within weighted and SMOTE tuning searches using training CV, specificity safeguards, practical

similarity bands and stability/tie-breaks. It did **not** approve a global overall thesis winner. The weighted C=1/scale

and SMOTE C=2/scale selections are unchanged. Policy A’s ROS recommendation extends beyond those within-strategy selections.

Policy B uses the already selected ten-fold SMOTE configuration, but choosing it as the overall candidate is still a new

global decision. It is also distinct from the historical five-fold C=1/gamma=auto SMOTE candidate used operationally.

Neither policy authorizes changing that model, Laravel inference, old artifacts, labels or recommendation eligibility.



**Recommendation:** ask the adviser to choose and record the selection policy first. For strict recall priority, endorse

ROS provisionally. If the adviser explicitly accepts the qualitative balanced-trade-off reasoning and approves SMOTE,

endorse the selected C=2/gamma=scale SMOTE SVM provisionally, retaining weighted SVM as the non-resampling comparator.

Document the accepted false-alert trade-off, near-tie interpretation and strategy approval. There is no automatic winner

or automatic deployment from this report, and no new threshold, weighting formula or holdout decision is introduced.



## 7. Thesis-ready interpretation



“The final SOP 1 decision depended on the selection policy rather than a universally superior classifier. Under strict

mean-recall-first selection, SVM with random oversampling was the provisional candidate, with ten-fold mean recall of

75.50%, F1 of 0.503 and balanced accuracy of 65.23%. Under a recall-prioritized balanced-trade-off interpretation,

the selected SMOTE SVM was a conditional alternative: mean recall was 74.67%, F1 0.492 and balanced accuracy 66.82%,

with two fewer pooled false positives and the same eleven false negatives. The recall difference depended on only two

small validation folds. These results support an adviser-approved methodological choice, not statistical superiority or

independent validation. Both policies were assessed without using the historical holdout for selection.”



## 8. Interpretation limits and provenance



Only 108 genuine OOP students exist in the labeled cohort; ten-fold evaluation uses 86. Thirty-six of the 37 At-Risk labels

reflect verified later nonparticipation, and one reflects below-70 performance. This is not validated institutional failing-grade

prediction. Only two classes, class/intervention differences, missing engagement/task evidence, overlapping CV training sets,

post hoc selection and multiple comparisons limit inference. Same-fold tuning/reporting is not nested CV. Population SD

is not a confidence interval. No external validation exists; the historically inspected holdout cannot become independent confirmation.

Synthetic augmentation and the 455-row unlabeled system-wide simulation are not primary selection evidence here.

Sources: the three original metric JSONs listed in decision-evidence.json; fold-summary.json; the saved selection policy;

and ml/reports/oop-sop1-selection-analysis-v1/adviser-report.md. Full precision and exact parameters are preserved in

decision-evidence.json. Only cv_mean_metrics, cv_std_metrics, cv[].metrics, hyperparameters, sampler parameters and saved

pooled OOF outputs are extracted. No holdout metrics enter the report or evidence JSON. Output and input hashes accompany the guide.
