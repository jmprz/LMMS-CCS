# Understanding training counts and synthetic augmentation in the OOP ten-fold reports



**Synthetic augmentation experiment — 86 genuine OOP development students; NOT 455 system-wide supervised training.**



This guide reads saved artifacts only. No models were fitted, predictions generated, datasets edited, database accessed or earlier reports rewritten.

The comparison uses matched untuned baseline configurations. Tuned SVM candidates appear separately below.



## 1. Which number means what?



| Count | Meaning | What it does NOT mean |
|---|---|---|
| 108 | Entire genuine labeled OOP cohort: 37 At-Risk / 71 Not At-Risk | Not 108 students fitted in each CV fold |
| 86 | Development pool: 32 At-Risk / 54 Not At-Risk; all ten CV folds draw from this pool | Not 86 genuine training students plus a new validation cohort |
| 22 | Historical outer holdout: 5 At-Risk / 17 Not At-Risk | Not part of these CV fits or the augmentation evaluation |
| 77–78 | Genuine training students within one CV fold | Not the total research cohort size |
| 8–9 | Genuine validation students within that fold | Not synthetic; never used as augmentation donors |
| 5–15 / 15–26 | Additional synthetic training vectors for modest / larger augmentation | Not additional people or independently verified outcomes |
| 455 / 446 | System-wide descriptive student-class records / unique students | Not an approved 455-record labeled supervised cohort |



**108 = 86 + 22. In each CV fold, 86 = genuine training students + genuine validation students.**

Folds 1–6 use 77 + 9; folds 7–10 use 78 + 8. Each of the 86 development students is validation once

and training nine times. Adding training counts across folds double-counts people; it does not increase the sample size.

A filename containing Random Forest n=200 means 200 trees, not 200 students.



## 2. The exact ten fold counts



AR = At-Risk; NAR = Not At-Risk. Original and augmentation reports share these exact genuine fold assignments.



| Fold | Genuine fit | Fit AR | Fit NAR | Genuine validation | Validation AR | Validation NAR | Modest extra vectors | Larger extra vectors |
|---|---|---|---|---|---|---|---|---|
| 1 | 77 | 29 | 48 | 9 | 3 | 6 | 9 | 19 |
| 2 | 77 | 28 | 49 | 9 | 4 | 5 | 11 | 21 |
| 3 | 77 | 31 | 46 | 9 | 1 | 8 | 5 | 15 |
| 4 | 77 | 30 | 47 | 9 | 2 | 7 | 7 | 17 |
| 5 | 77 | 28 | 49 | 9 | 4 | 5 | 11 | 21 |
| 6 | 77 | 27 | 50 | 9 | 5 | 4 | 13 | 23 |
| 7 | 78 | 26 | 52 | 8 | 6 | 2 | 15 | 26 |
| 8 | 78 | 31 | 47 | 8 | 1 | 7 | 6 | 16 |
| 9 | 78 | 31 | 47 | 8 | 1 | 7 | 6 | 16 |
| 10 | 78 | 27 | 51 | 8 | 5 | 3 | 13 | 24 |



The no-augmentation arm adds zero vectors. All arms have zero synthetic validation examples and zero student-group overlap.

The entire 22-person holdout remains outside augmentation fitting, generation and scoring.



## 3. Effective training counts are not genuine student counts



Modest targets a minority/majority training-vector ratio of 0.8; larger targets 1.0.

Synthetic count = floor(target ratio × genuine majority count) − genuine minority count.

Genuine people and their original class balance remain unchanged; only the fit matrix grows.



| Fold | None AR/NAR | Modest AR/NAR | Larger AR/NAR | None total vectors | Modest total vectors | Larger total vectors |
|---|---|---|---|---|---|---|
| 1 | 29/48 | 38/48 | 48/48 | 77 | 86 | 96 |
| 2 | 28/49 | 39/49 | 49/49 | 77 | 88 | 98 |
| 3 | 31/46 | 36/46 | 46/46 | 77 | 82 | 92 |
| 4 | 30/47 | 37/47 | 47/47 | 77 | 84 | 94 |
| 5 | 28/49 | 39/49 | 49/49 | 77 | 88 | 98 |
| 6 | 27/50 | 40/50 | 50/50 | 77 | 90 | 100 |
| 7 | 26/52 | 41/52 | 52/52 | 78 | 93 | 104 |
| 8 | 31/47 | 37/47 | 47/47 | 78 | 84 | 94 |
| 9 | 31/47 | 37/47 | 47/47 | 78 | 84 | 94 |
| 10 | 27/51 | 40/51 | 51/51 | 78 | 91 | 102 |



For example, fold 1 contains 77 genuine training students (29 AR + 48 NAR) and 9 genuine validation students.

Modest adds 9 hypothetical AR vectors: 86 effective training vectors, but still only 77 genuine training students.

That effective total of 86 is a numerical coincidence: it is not all 86 development students used for fitting.

Larger adds 19 vectors: 96 effective vectors (48/48), still only 77 genuine training students.

Donors are exclusively same-class genuine training students. Labels on interpolated vectors are an experimental

label-preservation assumption, not newly observed student outcomes. Fractional counts and implausible combinations can result.



## 4. Matched six-algorithm metric comparison



Each algorithm has identical parameters across its none/modest/larger arms. None reproduces the original ten-fold

baseline. The six algorithms are not tuned here. Median imputation and scaling were fitted only on genuine training

rows; original tree/non-tree scaling conventions are retained. All algorithms share the same synthetic pool per fold.

Shown below: **saved mean ± population SD**, not recalculated statistics. Percentage metrics use percent / percentage

points; F1 and ROC-AUC use their original 0–1 scale. Display rounding does not change the saved full-precision CSVs.

SD across overlapping CV folds is neither a confidence interval nor a significance test. These are CV, not holdout metrics.



### Logistic Regression



| Arm | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| none | 63.89 ± 15.97 | 47.50 ± 39.45 | 29.67 ± 30.38 | 84.79 ± 18.03 | 0.297 ± 0.232 | 57.23 ± 14.86 | 0.571 ± 0.255 |
| modest | 53.19 ± 12.93 | 32.50 ± 26.21 | 38.17 ± 33.67 | 60.21 ± 11.50 | 0.316 ± 0.253 | 49.19 ± 16.21 | 0.573 ± 0.225 |
| larger | 60.28 ± 11.11 | 43.14 ± 25.96 | 75.50 ± 31.66 | 55.54 ± 12.62 | 0.498 ± 0.237 | 65.52 ± 13.69 | 0.584 ± 0.206 |



### Decision Tree



| Arm | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| none | 51.25 ± 13.26 | 22.50 ± 29.36 | 21.83 ± 32.51 | 69.75 ± 19.31 | 0.194 ± 0.250 | 45.79 ± 18.34 | 0.490 ± 0.252 |
| modest | 53.61 ± 14.70 | 29.50 ± 28.07 | 36.50 ± 37.29 | 67.43 ± 13.92 | 0.277 ± 0.238 | 51.96 ± 18.58 | 0.533 ± 0.238 |
| larger | 54.72 ± 12.29 | 33.33 ± 31.62 | 34.50 ± 33.05 | 65.25 ± 14.91 | 0.312 ± 0.277 | 49.88 ± 18.11 | 0.477 ± 0.225 |



### Random Forest



| Arm | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| none | 62.64 ± 12.61 | 48.00 ± 38.22 | 41.50 ± 33.02 | 71.68 ± 17.17 | 0.405 ± 0.298 | 56.59 ± 18.34 | 0.575 ± 0.292 |
| modest | 63.89 ± 14.05 | 49.83 ± 37.95 | 44.00 ± 34.48 | 71.44 ± 16.20 | 0.432 ± 0.308 | 57.72 ± 20.37 | 0.580 ± 0.297 |
| larger | 62.64 ± 13.56 | 49.00 ± 38.39 | 44.00 ± 34.48 | 70.43 ± 18.21 | 0.422 ± 0.307 | 57.21 ± 19.57 | 0.606 ± 0.273 |



### Gradient Boosting



| Arm | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| none | 55.69 ± 14.35 | 36.00 ± 34.48 | 37.00 ± 33.18 | 61.92 ± 25.28 | 0.336 ± 0.289 | 49.46 ± 20.97 | 0.457 ± 0.312 |
| modest | 57.92 ± 15.43 | 37.83 ± 34.82 | 39.50 ± 34.96 | 63.58 ± 25.79 | 0.363 ± 0.305 | 51.54 ± 22.64 | 0.492 ± 0.326 |
| larger | 56.81 ± 11.94 | 35.33 ± 34.75 | 39.50 ± 34.96 | 62.15 ± 24.07 | 0.343 ± 0.299 | 50.83 ± 20.30 | 0.553 ± 0.296 |



### SVM



| Arm | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| none | 63.61 ± 17.99 | 44.50 ± 37.04 | 39.17 ± 36.42 | 81.27 ± 20.32 | 0.349 ± 0.270 | 60.22 ± 16.67 | 0.734 ± 0.202 |
| modest | 61.39 ± 16.55 | 45.48 ± 28.58 | 59.67 ± 38.51 | 67.07 ± 16.34 | 0.430 ± 0.236 | 63.37 ± 17.88 | 0.624 ± 0.269 |
| larger | 61.25 ± 16.72 | 43.64 ± 25.16 | 72.17 ± 35.67 | 60.39 ± 14.23 | 0.488 ± 0.256 | 66.28 ± 17.82 | 0.629 ± 0.265 |



### KNN



| Arm | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| none | 63.61 ± 18.49 | 46.67 ± 33.16 | 58.17 ± 38.17 | 72.43 ± 15.55 | 0.447 ± 0.277 | 65.30 ± 18.65 | 0.643 ± 0.228 |
| modest | 64.58 ± 25.29 | 42.67 ± 36.90 | 66.00 ± 43.86 | 70.43 ± 15.73 | 0.482 ± 0.368 | 68.21 ± 25.14 | 0.656 ± 0.277 |
| larger | 62.36 ± 20.04 | 41.83 ± 29.73 | 67.67 ± 41.58 | 66.14 ± 12.63 | 0.464 ± 0.308 | 66.90 ± 21.79 | 0.654 ± 0.253 |



Effects are mixed: larger augmentation raises SVM mean recall and balanced accuracy but lowers its mean ROC-AUC.

KNN modest has the largest mean balanced accuracy in this fixed comparison. This does not establish a superior

population model, statistical significance or a new approved final candidate. No winner was selected.



## 5. Baseline SVM is not the tuned SVM comparison



| SVM evidence | Recorded configuration | Purpose / difference |
|---|---|---|
| Original ten-fold baseline | RBF; C=1; gamma=scale; class_weight=None; no sampler | Matched none control in the six-algorithm comparison |
| New modest/larger augmentation | RBF; C=1; gamma=scale; class_weight=None; custom audited SMOTE-style interpolation | Fixed augmentation amount comparison; not a tuned SVM |
| Original ten-fold selected weighted SVM | RBF; C=1; gamma=scale; class_weight=balanced | Selected within weighted tuning; same C/gamma does not mean same method |
| Original ten-fold selected experimental SMOTE SVM | RBF; C=2; gamma=scale; imbalanced-learn SMOTE k=5 | Different C and generation implementation; do not substitute it for baseline SVM |
| Historical five-fold final candidate | RBF; C=1; gamma=auto; SMOTE | Separate frozen five-fold package; not replaced by this experiment |



The original adviser folder includes six baseline files **plus two selected SVM files**. It therefore contains eight model reports,

not eight baseline algorithms. The augmentation folder contains six algorithms × three arms = 18 model reports.

SMOTE remains experimental pending adviser approval as final methodology. No deployment configuration was inspected or changed in this task.



## 6. Why the 455-record simulation has no supervised ten-fold metrics



The system-wide export contains 455 student-class observations from 446 students across eight classes. It has no complete

approved system-wide target-label column. The 108 historical OOP labels cannot automatically be transferred to different

subjects, current predictor cutoffs or repeated student-class memberships. The system-wide simulation changes hypothetical

feature values; it does not establish subsequent genuine academic outcomes, participation eligibility or authorized labels.

Without valid targets, accuracy, precision, recall, F1 and ROC-AUC for system-wide academic risk cannot be calculated honestly.

Its three scenarios each reuse the same 455 real base rows; they are not 1,365 genuine observations. Neither that simulation

nor existing SVM predictions were used as targets or training records in this OOP augmentation comparison.

The separate system-wide ten-fold readiness analysis assigns groups and describes data coverage; it is not supervised CV.

Clustering/PCA, where available, describes unlabeled patterns and cannot establish academic-risk classification accuracy.



## 7. Experiment and report inventory



| Exact repository-relative directory | Role | What it can demonstrate |
|---|---|---|
| ml/results/oop-temporal-baseline-v1/ | Frozen five-fold six-model baseline, 86/22 split | Historical genuine OOP evaluation; not expanded system-wide evidence |
| ml/results/oop-temporal-imbalance-v1/ | Frozen five-fold 22 supported model/strategy combinations | Training-only imbalance comparisons |
| ml/results/oop-temporal-svm-tuning-v1/ | Frozen five-fold bounded twelve-configuration SVM tuning | Recorded training-CV selection, not new tuning |
| ml/results/oop-temporal-final-candidate-v1/ | Frozen selected five-fold model package | Historical candidate and limitations; unchanged |
| ml/results/oop-temporal-10fold-v1/ | Frozen ten-fold baseline, imbalance and bounded tuning | Saved genuine OOP folds and model comparisons |
| ml/reports/oop-temporal-10fold-adviser-v1/ | Eight model CSV reports | Six baseline plus two selected SVM configurations; combined includes summary rows |
| ml/experiments/oop-synthetic-augmentation-10fold-exploratory-v1/ | New isolated 180-fit augmentation experiment | 86-person development CV, no holdout evaluation; no deployed model |
| ml/reports/oop-synthetic-augmentation-10fold-adviser-v1/ | 18 model CSV reports | Matched none/modest/larger evidence; combined is exactly 180 fold rows |
| ml/reports/lmms-systemwide-features-v1/ | 455-row unlabeled descriptive export | Feature coverage, not system-wide supervised performance |
| ml/experiments/systemwide-synthetic-feature-simulation-v1/ | Three hypothetical-feature scenarios on 455 real base rows | Simulation sensitivity/coverage; no outcome labels |
| ml/experiments/systemwide-10fold-readiness-v1/ | 455-row grouped ten-fold readiness analysis | Group separation and fold data completeness; no classifiers |



## 8. Interpretation for the adviser



“We have 108 genuine labeled OOP students. We retained the historical 22-student holdout and used the other 86

for ten-fold cross-validation. Each fold fits on 77 or 78 genuine students and validates on 9 or 8 genuine students.

Synthetic augmentation adds training vectors only; it does not add research participants. We compared six unchanged

algorithms under three fixed augmentation levels. These findings apply to the small OOP research-defined endpoint,

not to a supervised 455-student population model.”



Thirty-six of 37 full-cohort At-Risk labels represent verified later nonparticipation; only one represents below-70

performance. These are not validated predictions of institutional failing grades. Validation folds can have one positive

student. Repeated historical holdout inspection, no external validation, two-class opportunity differences, substantial

missingness and multiple comparisons remain limitations. No new holdout performance or causal improvement is claimed.



## 9. Read-only validation and source trace



Both adviser packages and both source experiment inventories passed their existing checksum checks. All 18 new summary

rows and 252 saved mean/SD values were checked against the augmentation results JSON. The six none-arm configurations

and metrics match the corresponding original ten-fold baselines. Saved folds are byte-identical. No predictions or means/SD

were recomputed. Tables above only format recorded values for readability. Counts come from sample-size-and-balance.csv.

See validation-and-source-hashes.json for exact source fingerprints and checksums.sha256 for this new guide.
