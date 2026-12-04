# Selection rationale

SVM + SMOTE is designated the selected thesis ML candidate by the user's explicit freeze request. It is not claimed universally optimal. The primary rationale is stronger **training-only CV at-risk recall, F1 and balanced accuracy**, rather than holdout accuracy. The bounded-tuning choices were locked before their holdout evaluations.

| Candidate | C / gamma | CV recall | CV F1 | CV BA | CV AUC | Recall SD |
|---|---|---|---|---|---|---|
| Selected SMOTE SVM | 1 / auto | 83.17% | 0.632 | 71.50% | 0.673 | 20.39% |
| Selected weighted SVM comparator | 0.5 / scale | 78.17% | 0.581 | 65.77% | 0.718 | 18.64% |
| Untuned weighted SVM comparator | 1 / scale | 78.17% | 0.597 | 67.54% | 0.678 | 18.64% |

The principal non-resampling comparator remains **SVM + balanced class weights**. Both its selected and untuned forms remain visible. The selected weighted comparator has higher CV AUC and lower recall SD, and avoids interpolated training samples. Both selected strategies have the same recorded holdout confusion matrix [[12, 5], [1, 4]]. Thus holdout results do not establish SMOTE superiority. The candidate's minority-class CV advantage is a research choice with interpolation and stability trade-offs. Bounded tuning did not materially improve classification metrics over untuned SVM/SMOTE.

- Only 108 genuine students from two OOP classes: 86 training and 22 holdout. There are five at-risk holdout students; each changes sensitivity by 20 percentage points.
- 36 of 37 at-risk labels represent verified later posttest nonparticipation; only one represents below-70 performance. This primarily models the combined research-defined academic-risk endpoint, particularly later nonparticipation. It is not validated prediction of failing grades.
- The holdout was inspected in earlier baseline, imbalance and tuning studies. It is not a fresh independent test; final candidate designation does not erase that limitation.
- CV configuration selection and performance reporting used the same five training folds, without nested CV. Fold means can be optimistic; population SD is not a confidence interval.
- SMOTE introduces interpolated feature-space points, potentially fractional counts and educationally implausible combinations. These are not additional students or genuine observations.
- Experimental/control assignment remains outside X, but intervention, assessment difficulty and class opportunity differences may confound interpretation.
- Task and reading evidence have substantial missingness; existing reading totals can include legacy measurements. Numeric coverage does not prove verified active engagement.
- No claim of universal optimality, calibrated probabilities, external validity, deployment readiness or an institutional final-grade target. No full-cohort refit has been performed.
