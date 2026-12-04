# Adviser comparison: OOP training versus system-wide ML readiness



**The completed supervised evidence concerns 108 genuine historical OOP students, with CV on 86 development students. Synthetic augmentation is not supervised training on all 455 system-wide records.**



## Concise comparison



| Item | Original OOP supervised ten-fold | OOP synthetic augmentation ten-fold | System-wide feature dataset |
|---|---|---|---|
| Real population | 108 labeled observations / 108 students / 2 OOP classes | Same 108-person cohort; only its 86 development students enter fits | 455 student-class observations / 446 students / 8 active classes |
| Approved genuine labels | 37 At-Risk / 71 Not At-Risk; development 32/54 | Identical genuine labels; synthetic vectors inherit donor class as an experimental assumption | No complete approved system-wide target column; no new approved labels created by these packages |
| Genuine CV samples | 77–78 fitting + 8–9 validation students per fold | Exactly the same genuine fit/validation students | Grouped readiness allocation has 409–410 fitting-complement / 45–46 validation rows; no supervised fitting |
| Synthetic/resampled training | Baseline none; separate 22-combination imbalance study includes duplication/SMOTE only within training folds | None: 0; modest: 5–15; larger: 15–26 interpolated vectors per fold; not extra students | Original export: none; separate simulation has three alternative overlays on the same 455 base records, not new people |
| Predictors | Ten frozen v5 numerical fields at 2026-10-15 17:59:59 Asia/Manila | Identical fields, labels, prediction cutoff and saved partitions | Ten fields at 2026-11-06 12:27:36 Asia/Manila; partial coverage; 77 rows have both quiz fields withheld |
| Algorithms | LR, Decision Tree, Random Forest, Gradient Boosting, SVM, KNN; 22 supported imbalance combinations; bounded 12-config SVM search | Same six untuned baseline algorithms × 3 fixed augmentation arms = 180 CV fits | No academic-risk classifiers fitted; separate K-Means/PCA exploratory work exists |
| Validation | Seed-42 ten-fold StratifiedGroupKFold within fixed 86/22 outer split; zero group overlap | Exact saved ten folds; preprocessing fitted on genuine training rows; donors training-only; validation genuine | Seed-42 whole-student grouped readiness split, not target-stratified supervised CV; zero within-fold group overlap |
| Historical holdout | 22 genuine students; previously inspected, not new independent confirmation | 22 kept outside generation/fitting/scoring; no holdout predictions in this experiment | No validated risk-classification holdout or label balance |
| Legitimate metrics | Recorded fold means/population SD for seven supervised metrics and pooled genuine OOF counts | Same supervised metrics on genuine OOP validation students only | Feature missingness, fold coverage and unsupervised geometry only; no risk accuracy/precision/recall/F1/AUC |
| Interpretation | Small two-class temporal OOP endpoint, predominantly later nonparticipation | Training-only interpolation sensitivity on that same OOP endpoint | Descriptive/unsupervised/readiness evidence, not expanded supervised performance |



The 455-row export is a saved November 6 snapshot, not a claim about today’s database. No database was accessed for this comparison.

Current OOP class memberships in that export are 113, whereas the approved historical labeled cohort is 108. Different cutoffs

and membership scopes prevent treating those counts as interchangeable or automatically copying historical labels to the current rows.



## Recorded supervised performance: matched baseline configurations



Values below are **recorded ten-fold mean ± population SD**; recall/BA are percent ± percentage points. The original baseline

matches the augmentation none arm exactly for all six model configurations and all seven means/SDs.

Synthetic generation is custom audited SMOTE-style interpolation, not a claim of bit-identical imbalanced-learn SMOTE.

No parameters or folds were retuned. No system-wide records or simulated feature overlays entered these supervised fits.



| Algorithm | Original recall | Modest recall | Larger recall | Original BA | Modest BA | Larger BA |
|---|---|---|---|---|---|---|
| Logistic Regression | 29.67 ± 30.38 | 38.17 ± 33.67 | 75.50 ± 31.66 | 57.23 ± 14.86 | 49.19 ± 16.21 | 65.52 ± 13.69 |
| Decision Tree | 21.83 ± 32.51 | 36.50 ± 37.29 | 34.50 ± 33.05 | 45.79 ± 18.34 | 51.96 ± 18.58 | 49.88 ± 18.11 |
| Random Forest | 41.50 ± 33.02 | 44.00 ± 34.48 | 44.00 ± 34.48 | 56.59 ± 18.34 | 57.72 ± 20.37 | 57.21 ± 19.57 |
| Gradient Boosting | 37.00 ± 33.18 | 39.50 ± 34.96 | 39.50 ± 34.96 | 49.46 ± 20.97 | 51.54 ± 22.64 | 50.83 ± 20.30 |
| SVM | 39.17 ± 36.42 | 59.67 ± 38.51 | 72.17 ± 35.67 | 60.22 ± 16.67 | 63.37 ± 17.88 | 66.28 ± 17.82 |
| KNN | 58.17 ± 38.17 | 66.00 ± 43.86 | 67.67 ± 41.58 | 65.30 ± 18.65 | 68.21 ± 25.14 | 66.90 ± 21.79 |



Effects are mixed. Augmentation can increase recall while worsening specificity, precision or AUC. It does not establish

additional genuine observations, system-wide validity or statistically superior performance. Full seven-metric mean/SD

comparisons are supplied in the appendix and exact CV-only values in saved-evidence.json.



## Original imbalance and tuning evidence: distinguish the configurations



| Original ten-fold SVM configuration | Accuracy | Precision | Recall | Specificity | F1 | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| Untuned ROS: C=1, gamma=scale | 59.03 ± 15.03 | 45.14 ± 18.64 | 75.50 ± 29.85 | 54.96 ± 12.85 | 0.503 ± 0.184 | 65.23 ± 15.32 | 0.619 ± 0.230 |
| Selected balanced weights: C=1, gamma=scale | 59.03 ± 15.03 | 41.14 ± 23.50 | 72.17 ± 35.67 | 56.96 ± 11.89 | 0.470 ± 0.243 | 64.57 ± 16.72 | 0.694 ± 0.223 |
| Selected experimental SMOTE: C=2, gamma=scale | 61.25 ± 17.44 | 43.14 ± 25.77 | 74.67 ± 36.64 | 58.96 ± 13.76 | 0.492 ± 0.268 | 66.82 ± 18.39 | 0.678 ± 0.203 |



F1 and AUC use 0–1 units; remaining metrics are percentages. ROS duplicates training observations; SMOTE interpolates.

The tuned C=2 SMOTE candidate is different from baseline C=1 SVM and the augmentation experiment’s C=1 SVM.

These rows report saved CV, not holdout performance. The retained selection policy selected within SVM strategies and

did not automatically approve a global final winner. SMOTE final-methodology approval remains pending.

The historical five-fold deployed-candidate package is SVM+SMOTE C=1/gamma=auto; it has not been replaced.



## What the completed system-wide work actually shows



The source audit records 1067 missing predictor cells across 455 rows × ten fields, 1578 numerical zero cells, 4 students with repeated memberships and 9 additional memberships. Original zeros remain distinct from missing/withheld cells.

| Predictor | Numeric values available | Missing | Integrity-withheld cells within missing |
|---|---|---|---|
| quiz_avg | 185 | 270 | 77 |
| quiz_attempt_count | 378 | 77 | 77 |
| task_avg | 240 | 215 | 0 |
| submission_rate | 285 | 170 | 0 |
| late_submission_count | 455 | 0 | 0 |
| materials_accessed | 455 | 0 | 0 |
| material_session_count | 455 | 0 | 0 |
| reading_total_seconds | 455 | 0 | 0 |
| reading_avg_seconds | 120 | 335 | 0 |
| activity_count | 455 | 0 | 0 |



Quiz withholding protects 77 rows whose current aggregate would include mapped post-test evidence. It is not evidence that

those students had no quizzes. Missing task/reading averages and legacy durations limit comparability. Numeric availability

does not prove verified active engagement. Operational enrollment and institutional roster matching do not establish research consent.

The existing system-wide grouped readiness experiment puts every row in validation once, grouping repeated students.

It balances classes and observed-evidence marginals, not absent risk labels. Its fold counts are data-readiness diagnostics.

The separate K-Means/PCA experiment fits unlabeled geometry. Its saved silhouette values are 0.3121 (k=2), 0.3171 (k=3)

and 0.3601 (k=4); the README records 46.93% variance explained by two PCA components. These are **not** risk-classification

accuracy or evidence that clusters are At-Risk/Not At-Risk. Never compare silhouette numerically with supervised accuracy.

The feature simulation preserves real source values and withheld fields. Its sparse/moderate/dense scenarios respectively

fill 264/333/340 task-feature cells, leaving 803/734/727 missing cells. Each still has the same 455 base records and no

genuine new labels. Those hypothetical values cannot establish real learning behavior or create a supervised ground truth.



## Missing requirements for actual system-wide supervised training



1. **Authorized cohorts:** verify class participation approval, eligible rosters, consent/waiver and withdrawal/exemption handling; do not automatically enroll all active students.

2. **Comparable later outcomes:** map actual applicable later assessments or an explicitly approved alternative outcome to each student/class. Adopt a documented target policy consistently; do not silently equate subject scores or official grades with the OOP endpoint.

3. **Temporal predictor capture:** establish a valid pre-outcome prediction boundary and immutable ten-field feature capture for each cohort. The November 6 snapshot cannot serve as pre-outcome X for already completed October outcomes. Historical reconstruction requires independently verifiable source/version timing.

4. **Verified labels and exclusions:** obtain real numerical outcomes or verified required nonparticipation under the approved policy. Missing, ungraded, ambiguous and exempt cases remain excluded/indeterminate; no zero-score fabrication or transfer of labels across subjects.

5. **Matched provenance and grouping:** join consent, class, features and outcomes unambiguously; verify duplicate keys and repeat students. Use stable authorized student grouping keys across cohorts. Report-local IDs in the 455 export are not asserted stable across unrelated exports.

6. **Coverage and comparability review:** examine class opportunities, assessment difficulty/equivalence, missingness, zero-heavy counts and legacy engagement measurements. Any change to frozen feature definitions requires a reviewed new version, not a silent v5 repair.

7. **Evaluation feasibility:** count genuine labeled students and labels per class/group, then check whether ten group-aware folds can each contain both target classes. Rebuild authorized label-stratified folds; do not assume readiness-only folds are already valid supervised folds. If infeasible, seek approval for a defensible alternative.

8. **Leakage-safe training and approval:** predefine selection criteria, genuine evaluation partitions and class/subject generalization checks. Fit imputation/scaling/augmentation only within training partitions; keep validation/test genuine. Obtain methodological authorization before any expanded experiment or deployment.

Neither existing SVM predictions, K-Means clusters, synthetic features nor low predictor scores can supply the missing genuine outcomes. The 108 approved historical OOP labels remain useful evidence, but do not constitute a complete label set for the current 455-row export.



## Completed-experiment inventory and saved dates



| Package | Saved timestamp / source cutoff | Role |
|---|---|---|
| ml/results/oop-temporal-baseline-v1/ | Historical five-fold | Original six-model supervised baseline; fixed 86/22 split |
| ml/results/oop-temporal-imbalance-v1/ | Historical five-fold | 22 supported model/imbalance combinations |
| ml/results/oop-temporal-svm-tuning-v1/ | Historical five-fold | Bounded SVM tuning; no new search |
| ml/results/oop-temporal-final-candidate-v1/ | Historical five-fold | Frozen model package; unchanged |
| ml/results/oop-temporal-10fold-v1 | 2026-11-05T18:24:16.256298+00:00 | Six-model ten-fold baseline, 22 imbalance combinations, twelve search configurations |
| ml/experiments/oop-synthetic-augmentation-10fold-exploratory-v1 | 2026-11-07T07:44:32.500704+00:00 | 180 training-only augmentation CV fits; no holdout scoring |
| ml/reports/lmms-systemwide-features-v1 | 2026-11-06 12:27:36 Asia/Manila | 455-row descriptive feature snapshot |
| ml/experiments/systemwide-10fold-readiness-v1 | 2026-11-06 12:27:36 Asia/Manila | Grouped ten-fold data-readiness analysis; no risk model |
| ml/experiments/systemwide-unsupervised-exploratory-v1 | 2026-11-06T17:00:54.654671+00:00 | K-Means/PCA; no risk labels |
| ml/experiments/systemwide-synthetic-feature-simulation-v1 | 2026-11-07T07:31:56.056414+00:00 | Hypothetical additional features; no outcomes |



Adviser-facing CSVs are in ml/reports/oop-temporal-10fold-adviser-v1/ and ml/reports/oop-synthetic-augmentation-10fold-adviser-v1/.

The separate SOP 1 decision reports provide provisional policy comparisons, not additional experiments. SOP 4 descriptive

pre/post tables concern matched assessment participation and exposure; they do not generate additional system-wide ML labels.



## Suggested adviser explanation



“We completed supervised ten-fold comparisons on the genuine OOP cohort. Synthetic augmentation tested additional

training vectors using the same 86 development students and genuine validation records; it did not expand the genuine

labeled population. The broader LMMS export contains 455 student-class records from 446 students, but lacks a complete

approved set of subsequent outcomes and labels at a verified prediction boundary. Its completed analyses therefore

demonstrate feature availability, grouping readiness and exploratory patterns—not system-wide academic-risk prediction

performance. Broader supervised training requires authorized, temporally valid and consistently labeled observations.”



Limitations remain: only two OOP classes; 36/37 At-Risk labels represent later nonparticipation; tiny positive validation

counts; previously inspected holdout; same-fold tuning/selection; no external validation. No causal, statistically superior

or system-wide model-quality claim is supported by the comparisons.



## Appendix: complete matched six-model augmentation metrics



Recorded mean ± population SD. none is the original six-model baseline control. Percentages for accuracy, precision,

recall, specificity and BA; F1/AUC use 0–1 units. No fold mean or SD was recomputed.



| Algorithm / arm | Accuracy | Precision | Recall | Specificity | F1 | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| Logistic Regression / none | 63.89 ± 15.97 | 47.50 ± 39.45 | 29.67 ± 30.38 | 84.79 ± 18.03 | 0.297 ± 0.232 | 57.23 ± 14.86 | 0.571 ± 0.255 |
| Logistic Regression / modest | 53.19 ± 12.93 | 32.50 ± 26.21 | 38.17 ± 33.67 | 60.21 ± 11.50 | 0.316 ± 0.253 | 49.19 ± 16.21 | 0.573 ± 0.225 |
| Logistic Regression / larger | 60.28 ± 11.11 | 43.14 ± 25.96 | 75.50 ± 31.66 | 55.54 ± 12.62 | 0.498 ± 0.237 | 65.52 ± 13.69 | 0.584 ± 0.206 |
| Decision Tree / none | 51.25 ± 13.26 | 22.50 ± 29.36 | 21.83 ± 32.51 | 69.75 ± 19.31 | 0.194 ± 0.250 | 45.79 ± 18.34 | 0.490 ± 0.252 |
| Decision Tree / modest | 53.61 ± 14.70 | 29.50 ± 28.07 | 36.50 ± 37.29 | 67.43 ± 13.92 | 0.277 ± 0.238 | 51.96 ± 18.58 | 0.533 ± 0.238 |
| Decision Tree / larger | 54.72 ± 12.29 | 33.33 ± 31.62 | 34.50 ± 33.05 | 65.25 ± 14.91 | 0.312 ± 0.277 | 49.88 ± 18.11 | 0.477 ± 0.225 |
| Random Forest / none | 62.64 ± 12.61 | 48.00 ± 38.22 | 41.50 ± 33.02 | 71.68 ± 17.17 | 0.405 ± 0.298 | 56.59 ± 18.34 | 0.575 ± 0.292 |
| Random Forest / modest | 63.89 ± 14.05 | 49.83 ± 37.95 | 44.00 ± 34.48 | 71.44 ± 16.20 | 0.432 ± 0.308 | 57.72 ± 20.37 | 0.580 ± 0.297 |
| Random Forest / larger | 62.64 ± 13.56 | 49.00 ± 38.39 | 44.00 ± 34.48 | 70.43 ± 18.21 | 0.422 ± 0.307 | 57.21 ± 19.57 | 0.606 ± 0.273 |
| Gradient Boosting / none | 55.69 ± 14.35 | 36.00 ± 34.48 | 37.00 ± 33.18 | 61.92 ± 25.28 | 0.336 ± 0.289 | 49.46 ± 20.97 | 0.457 ± 0.312 |
| Gradient Boosting / modest | 57.92 ± 15.43 | 37.83 ± 34.82 | 39.50 ± 34.96 | 63.58 ± 25.79 | 0.363 ± 0.305 | 51.54 ± 22.64 | 0.492 ± 0.326 |
| Gradient Boosting / larger | 56.81 ± 11.94 | 35.33 ± 34.75 | 39.50 ± 34.96 | 62.15 ± 24.07 | 0.343 ± 0.299 | 50.83 ± 20.30 | 0.553 ± 0.296 |
| SVM / none | 63.61 ± 17.99 | 44.50 ± 37.04 | 39.17 ± 36.42 | 81.27 ± 20.32 | 0.349 ± 0.270 | 60.22 ± 16.67 | 0.734 ± 0.202 |
| SVM / modest | 61.39 ± 16.55 | 45.48 ± 28.58 | 59.67 ± 38.51 | 67.07 ± 16.34 | 0.430 ± 0.236 | 63.37 ± 17.88 | 0.624 ± 0.269 |
| SVM / larger | 61.25 ± 16.72 | 43.64 ± 25.16 | 72.17 ± 35.67 | 60.39 ± 14.23 | 0.488 ± 0.256 | 66.28 ± 17.82 | 0.629 ± 0.265 |
| KNN / none | 63.61 ± 18.49 | 46.67 ± 33.16 | 58.17 ± 38.17 | 72.43 ± 15.55 | 0.447 ± 0.277 | 65.30 ± 18.65 | 0.643 ± 0.228 |
| KNN / modest | 64.58 ± 25.29 | 42.67 ± 36.90 | 66.00 ± 43.86 | 70.43 ± 15.73 | 0.482 ± 0.368 | 68.21 ± 25.14 | 0.656 ± 0.277 |
| KNN / larger | 62.36 ± 20.04 | 41.83 ± 29.73 | 67.67 ± 41.58 | 66.14 ± 12.63 | 0.464 ± 0.308 | 66.90 ± 21.79 | 0.654 ± 0.253 |



## Verification

Source package integrity checks passed. Saved fold assignments are byte-identical across OOP experiments, and all six

no-augmentation controls match their original seven means/SDs and model parameters. saved-evidence.json contains only

the relevant saved aggregates and exact metric values. validation-and-source-hashes.json records input fingerprints;

checksums.sha256 binds the new report. No model artifacts were loaded or executed; no database connection occurred.
