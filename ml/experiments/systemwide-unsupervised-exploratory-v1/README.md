# System-wide unsupervised exploration — not academic-risk classification

455 student-class rows / 446 students / 8 classes. All rows retained. Seed 42.
Source cutoff: 2026-11-06 12:27:36 Asia/Manila; v5. No target labels.

Median imputation and standard scaling are fitted on this exploratory dataset only.
K-Means uses ten standardized numerical predictors. PCA is visualization only.
No primary k is selected. Cluster numbers have no risk or ordinal meaning.

| k | Silhouette | Smallest cluster | Largest cluster | Class NMI | Missingness-pattern NMI |
|---|---:|---:|---:|---:|---:|
| 2 | 0.3121 | 169 | 286 | 0.1412 | 0.2754 |
| 3 | 0.3171 | 12 | 285 | 0.1467 | 0.2775 |
| 4 | 0.3601 | 11 | 266 | 0.1980 | 0.3107 |

Two PCA components explain 46.93% of standardized variance.
Silhouette measures within-dataset geometric separation, not accuracy or academic validity.
NMI is a post-hoc association diagnostic (0 to 1), not classification accuracy or causal evidence.

## Source and files
Source: ml/reports/lmms-systemwide-features-v1/LMMS_All_Students_Engineered_Features.csv.
dataset-audit.json and missingness-summary.csv document the audit before fitting.
cluster-assignments.csv contains report-local row IDs and arbitrary clusters only.
pca-projection.csv contains all 455 projections and anonymous class categories.
cluster-feature-summaries.csv distinguishes observed means from imputed centroids.
Class, missingness, source withholding and repeated membership diagnostics never enter X.
No individual student-group keys, identities, labels or SVM predictions are exported.
PCA scatter plots use transparency; coincident observations overlap.

## Reproduction (new directory only)
Use the recorded Python and analysis-requirements.txt in an isolated environment.
Install plot-requirements.txt separately; pass its site-packages path through --plot-deps.
From repository root:
```powershell
ml/.venv/Scripts/python.exe -B ml/tools/explore_systemwide.py --audit-only
ml/.venv/Scripts/python.exe -B ml/tools/explore_systemwide.py --authorize-exploration --output ml/experiments/systemwide-unsupervised-exploratory-v1-reproduction --plot-deps "PATH_TO_ISOLATED_PLOT_PACKAGES"
```
Tests verify deterministic refitting separately. Numeric reports should match with the pinned environment;
timestamps, git state and rendered binary file bytes are not cross-machine reproducibility guarantees.

## Optional SVM comparison — proposal only
No SVM inference was performed. A separately authorized study could cross-tab frozen-model
outputs and clusters as agreement diagnostics only, with scope warnings outside OOP.
Predictions cannot be ground truth. Do not infer accuracy or relabel clusters.

## Limitations
These are exploratory indicator profiles, NOT At-Risk/Not At-Risk classifications.
No valid system-wide ground truth exists; no accuracy, precision, recall or F1 is computed.
Silhouette/CH/DB scores describe geometry on this dataset, not predictive validity.
Class, program, report IDs, availability flags and missingness masks never enter X.
Class opportunity/difficulty differences affect measured counts, rates and averages.
Median imputation removes explicit missingness but can create common artificial profiles.
77 observations have quiz features withheld because of mapped-posttest overlap. Masks
are diagnostic only, but resulting imputed values can still reflect that redaction pattern.
Zero reading totals do not prove no reading; legacy durations do not establish verified
active engagement. No clipping, log transformation, new normalization or row deletion.
Four students appear in multiple classes. All 455 rows remain, but only 446 are unique
students; repeated memberships carry extra weight and are not independent participants.
Standard scaling does not remove outlier sensitivity, correlated-feature weighting or
class confounding. PCA is a lossy 2D view; clusters are fitted in ten dimensions.
Overlapping plotted points may hide other observations; all 455 projection rows exist.
No cluster stability, external validation, causal effect or research-consent claim is made.
The source scope is operational membership, not the 108-person consenting OOP cohort.
Use only as private internal exploration; broader sharing/inferential research needs review.
No database, frozen SVM, saved risk predictions, outcomes or synthetic rows are used.
