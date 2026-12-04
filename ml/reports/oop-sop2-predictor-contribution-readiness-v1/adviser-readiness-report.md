# SOP 2 predictor contribution: audit and analysis readiness



**Finding: no verified feature-importance, permutation-importance or SHAP contribution results were found for the shortlisted RBF SVMs. No new importance analysis was executed.**

**SOP 2 is ready for a proposed analysis protocol, not for a Chapter 4 claim ranking the predictors.**



## 1. What was inspected and found



| Source | Verified evidence available | Does it establish SVM predictor contribution? |
|---|---|---|
| storage/app/risk-datasets/oop-temporal-labeled-v1.csv and .schema.json/.provenance.json | 108 genuine students; 37 At-Risk/71 Not At-Risk; historical cutoff 2026-10-15 17:59:59 Asia/Manila | No; these bind observations and outcome provenance |
| ml/results/oop-temporal-10fold-v1/ | Saved grouped folds; seven performance means/SDs; genuine OOF predictions and confusion matrices; model parameters; full-development fitted models | No; prediction quality is not attribution |
| ml/results/oop-temporal-final-candidate-v1/feature-list.json and model-card.md | Ten inputs, missingness, five-fold candidate configuration and limitations | No; input lists/coverage are not importance rankings |
| ml/lmms_ml/temporal_tenfold.py, temporal_imbalance.py, temporal_svm_tuning.py, modeling.py | Training, fold-local preprocessing, scoring and packaging; no permutation/importance calculation found | No existing contribution workflow found |
| app/Services/FrozenResearchAnalyticsService.php and research-ml views | Saved baseline/CV/tuning metrics presented in Admin Analytics | No verified attribution table or computation found |
| ml/reports/, ml/experiments/ and docs/ | Feature engineering, distributions, missingness, clustering/PCA, simulation, candidate-selection and descriptive pre/post reports | No; averages, PCA or cluster centroids are not shortlisted-SVM importance |
| ml.zip (filename inventory only) | No non-dependency feature-importance/permutation/contribution result filenames found | Informational archive only; not treated as verified current evidence |



The structured search examined 214 JSON files and 189 CSV headers under ml/ and storage/app/risk-datasets/, excluding

virtual environments and caches. No importance/contribution/SHAP result fields were found. Code/document and filename

searches also found no verified SVM contribution artifacts. Names such as decision_function_shape or library shape files

are not SHAP explanations. This is a repository-scoped finding, not a claim that no external analysis exists.

Serialized models were not deserialized, executed or inspected through private internals. No inference, fitting or database access occurred.



## 2. Which SVM would SOP 2 explain?



| Configuration | Recorded setup | Status | Contribution analysis status |
|---|---|---|---|
| Ten-fold SVM + Random Oversampling | RBF; C=1; gamma=scale; class_weight=None; RandomOverSampler auto, seed 42 | Provisional recall-first SOP 1 candidate; not a finalized global/deployed replacement | Missing |
| Ten-fold selected SVM + SMOTE | RBF; C=2; gamma=scale; class_weight=None; SMOTE k=5, auto, seed 42 | Selected within its bounded strategy search; provisional global trade-off choice; SMOTE approval pending | Missing |
| Ten-fold selected weighted SVM | RBF; C=1; gamma=scale; class_weight=balanced; no sampler | Selected within weighted strategy search; principal non-resampling comparator; no new overall final designation | Missing |
| Historical frozen five-fold final candidate | RBF; C=1; gamma=auto; SMOTE k=5, auto, seed 42 | Finalized historical package; default local inference artifact path in config/research_ml.php; runtime not invoked | Missing; distinct five-fold configuration |



Do not attach a ten-fold C=2/gamma=scale explanation to the five-fold C=1/gamma=auto model. The current shortlist decision

is conditional on adviser-approved SOP 1 policy; no single new overall final classifier was approved by these reports.

A coefficient table cannot be extracted as original-input feature weights from these nonlinear RBF SVMs. SVC.coef_

is available for a linear kernel; dual coefficients describe support-vector expansion, not one weight per original predictor.

The parameter coef0=0 is not a predictor coefficient and has no such interpretation. [scikit-learn 1.7.2 SVC reference](https://scikit-learn.org/1.7/modules/generated/sklearn.svm.SVC.html)



## 3. Critical leakage issue: the saved joblib is not a fold model



The ten-fold package has 30 .joblib artifacts: six baseline, 22 supported imbalance and two selected tuned pipelines.

Code inspection shows cross_validate fits each fold, scores genuine validation data, and retains metrics/predictions.

It does not save those fold-fitted pipelines. Later, the packaging loop fits each saved pipeline on all **86 development

students**, then saves that full-development model. Metadata confirms 86 genuine fit students for every shortlisted joblib.

**Using one of those joblibs to permute its supposed CV validation rows would be in-sample analysis**: those students

were already used in its fitting. Existing OOF predictions cannot substitute for a fitted fold model when a feature is shuffled.

No fold-indexed model checkpoints were found in the inspected result files. Consequently an honest fold-validation

permutation analysis needs **new isolated reconstruction fits with explicit approval**, not reuse of the 86-student model.

Do not use the 22-person previously inspected holdout as a convenient workaround; preserve it outside this proposed analysis.



## 4. Verified predictor scope and coverage, not importance



| Model predictor | Observed numerical values / 108 | Missing / 108 |
|---|---|---|
| quiz_avg | 96 | 12 |
| quiz_attempt_count | 108 | 0 |
| task_avg | 53 | 55 |
| submission_rate | 55 | 53 |
| late_submission_count | 108 | 0 |
| materials_accessed | 108 | 0 |
| material_session_count | 108 | 0 |
| reading_total_seconds | 108 | 0 |
| reading_avg_seconds | 25 | 83 |
| activity_count | 108 | 0 |



These counts describe the full historical cohort, not training-fold imputation statistics. They must not be used to fit a

global imputer. Missing task_avg (55), submission_rate (53) and reading_avg_seconds (83) warrant particular caution.

activity_duration_seconds and optional attendance_rate were all missing and excluded from the historical scalar model.

current_academic_grade and violation_count are excluded; structured topics have no approved scalar encoding. This does

not modify the wider frozen v5 collection schema. The model explanation must use the exact ten saved inputs only.

Targets, post-test scores, completion state, risk reason, experiment/class metadata and student_group_key are not X.



## 5. Proposed leakage-safe validation permutation protocol — NOT executed



### Approval and fixed scope

Obtain approval for the three exact ten-fold shortlist configurations and their interpretation status. Preserve the dataset

SHA-256, schema/provenance hashes, ten predictors, cutoff, labels, original 86/22 split, saved ten grouped folds, seed 42

and recorded dependency versions. This would require **30 reconstruction fits** (3 candidates × 10 folds), not tuning or

a full-cohort/deployed-model refit. Do not implement or execute these fits until separately authorized.

Use a new directory such as ml/experiments/oop-sop2-validation-permutation-v1/. Keep all original model/result files immutable.

The historical five-fold candidate, if the adviser also wants it explained, needs a separately labeled five-fold protocol and

its own original saved folds; it cannot inherit the ten-fold explanation. It is not included in the proposed 30-fit scope.

### Reconstruct and verify each training-fold pipeline

1. For each saved fold, admit only its 77–78 genuine training rows to fit. Assert both classes and zero student-group overlap with validation and the 22-person holdout.

2. Reuse the original pipeline factory and exact parameters: training-fold median imputer, training-fold StandardScaler, original fit-only treatment and SVC. Fit imputation/scaling on genuine fitting rows only, before ROS/SMOTE. Balanced weights derive only from that fit.

3. Preserve genuine raw NULLs and zeros; apply the frozen imputer only inside the fitted pipeline. No global statistics, new missingness predictors, feature selection, synthetic FPROG data or 455-row overlays.

4. Reproduce each saved unpermuted validation confusion matrix, label predictions and seven metrics against its exact source file. Stop the affected analysis if the environment, pipeline or predictions do not reproduce; do not silently relax tolerances or retune.

### Permute genuine validation inputs only

5. Use that fold’s untouched 8–9 genuine validation records. Make a temporary copy; shuffle one original input column among those validation rows, including its existing NULL entries. Leave y, identifiers and all other fields aligned. Never shuffle labels.

6. Pass the perturbed copy through the already fitted whole pipeline. Use predict/decision_function only: do not fit, refit preprocessing or resample during permutations. imbalanced-learn sampling must stay fit-only. No validation or holdout student can be a training donor.

7. Proposed reproducibility setting for approval: 100 repeats, base seed 42, deterministic fold/feature/repeat permutations shared across candidates for paired comparisons. This is a proposed Monte Carlo budget, not an existing result; do not search seeds/repeats to obtain a ranking.

8. Save baseline score, each perturbed score and signed difference. Permutation importance = unpermuted score minus permuted score, for the same validation set and metric. Larger positive drops indicate greater reliance by that model under that perturbation; they are not causal effects.

Validation-only permutation measures dependence of performance on an input and can be applied to nonlinear fitted estimators. It depends on the scoring metric and evaluation sample. [scikit-learn 1.7.2 permutation guidance](https://scikit-learn.org/1.7/modules/permutation_importance.html)

### Scoring and uncertainty to prerecord

- Primary attribution metric: At-Risk recall, reflecting the proposed SOP 1 priority, subject to adviser confirmation. Secondary: F1 and balanced accuracy. Report precision/specificity safeguards and supporting ROC-AUC/accuracy as separately labeled views, not a pooled composite.

- Keep the original fixed SVC decision boundary and historical zero_division=0 convention. AUC uses decision_function margins, not invented calibrated probabilities. No probability calibration or threshold tuning.

- For each fold/feature/metric, summarize the repeated signed score drops and permutation SD. Then report the unweighted mean of fold-average drops and population SD across ten folds, matching the original fold weighting. Keep these two SD sources separate; neither is a confidence interval.

- Show fold-level values, usable-feature/repeat counts, rank stability and baseline performance. Ten dependent folds and many permutation repeats are not ten independent replications or hundreds of independent students. Do not report a significance claim from those SDs.

- Do not concatenate independently fitted SVM margins into a pooled AUC. A pooled OOF attribution statistic, if later desired, requires a separately specified aggregation and must not replace the mean-fold analysis.

- Preserve negative importance estimates; do not clip them to zero or force all importances to sum to 100%. A zero or negative drop can reflect weak reliance, redundancy, small-sample noise or weak baseline performance.

- If a column is constant in validation, its permutation mechanically changes nothing. If the original training-all-missing rule dropped it, mark it not used in that fit. Neither situation proves the feature is educationally irrelevant. All-missing or undefined outputs remain explicitly unavailable where appropriate.

### Correlated and constrained predictors

Single-column shuffles can break relationships among quiz means/counts, task scores/submission indicators, and material

counts/durations. Correlation can also spread or mask importance. Do not call a low individual importance proof that

an input has no signal. No causal direction can be inferred from the sign of a performance drop.

For adviser approval, an optional **separate grouped-permutation sensitivity analysis** could jointly shuffle predeclared

sets: quiz_avg + quiz_attempt_count; task_avg + submission_rate + late_submission_count; materials_accessed +

material_session_count + reading_total_seconds + reading_avg_seconds; activity_count alone. Use one row permutation

within each set to preserve its internal relationships. This is an analysis perturbation, not a new predictor definition.

Do not choose groups from favorable validation results or normalize raw means as importance. Both single and grouped

permutations remain model-dependent sensitivity analyses, not causal or conditional importance guarantees.

### Proposed outputs and checks

Save exact configuration/status, source and fold hashes, original/perturbed metric scores, repeat seeds, per-fold drops,

separate repeat/fold variability summaries, availability/constant-feature notes, baseline-reproduction checks, environment

versions and integrity manifests. Export aggregate feature/metric results only; keep student identities/group secrets and

row-level outcome linkage out of adviser outputs. Do not overwrite existing OOP, simulation or model packages.

Tests should reject group/holdout overlap, a sampler running during predict, preprocessing fit on validation, source

mutation, predictor/target mixing, changed model parameters, all-missing-as-zero substitution and altered frozen hashes.

Use software fixtures to test deterministic permutations, constant-column behavior, negative drops and aggregation.

The actual explanation remains post hoc on previously used development folds: it must not be used for feature selection

and then reported as independently validated performance on the same folds. Any later feature removal/model change

requires a new approved experiment and appropriate independent/nested evaluation.



## 6. What Chapter 4 can and cannot say today



| Statement | Readiness / supporting source |
|---|---|
| The SVM analyses used the ten listed frozen numerical predictors | Supported: feature-list.json, source schema and model manifests |
| Some predictors have substantial missingness | Supported descriptively: task_avg 55/108 missing; reading_avg_seconds 83/108 missing |
| The shortlisted SVMs differ in sampling/weighting and C | Supported: exact saved hyperparameters and selected-configurations.json |
| A particular predictor is the most important or contributes X% | Not supported: no verified attribution results |
| RBF SVM coefficient magnitudes rank the ten predictors | Invalid method: no original-feature linear coef_ interpretation |
| Large reading/activity averages prove importance | Not supported: scale/distribution is not model contribution |
| PCA loadings, cluster centroids or tree importance explain the SVM | Not supported: different estimator/objective; cannot transfer attributions |
| Permutation results would explain failing institutional grades | Not supported: 36/37 At-Risk cases are verified later nonparticipation; endpoint differs |
| A predictor causally improves grades or has a protective direction | Not supported by predictive importance, even after the proposed analysis |



### Thesis-ready current statement

“The shortlisted RBF SVM classifiers used ten frozen LMS predictors. Existing artifacts verify their input definitions,

missingness and predictive performance, but do not yet provide a validated predictor-contribution ranking. Consequently,

no individual predictor is identified as most influential in the present Chapter 4 evidence. A separately approved

validation-fold permutation analysis is proposed to measure model-specific sensitivity using genuine out-of-fold

observations while retaining training-only preprocessing and imbalance treatment.”



## 7. Recommendation and integrity

**Do not publish an SOP 2 importance ranking yet.** Ask the adviser to confirm which classifier(s) the SOP explains,

the recall-first attribution scoring, repeat/aggregation plan, and whether grouped sensitivity is desired. Obtain explicit

authorization for 30 fixed reconstruction fits before executing the proposed three-model ten-fold analysis. No feature

formula, label, research semantics, model configuration or deployed artifact needs to change to prepare that analysis.

This task created this readiness report only. No models were loaded, retrained, evaluated or deployed. Dataset hashes

and original artifact inventories were checked. audit-evidence.json records scope, source fingerprints, candidate

identities and the absence of existing results (NULL, not fabricated zero importance); checksums.sha256 binds this package.
