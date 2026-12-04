# Real LMMS rows with simulated features — SIMULATION ONLY

455 real student-class base records / 446 students / eight anonymous classes. No new students or labels.
Three alternative scenarios each contain the same 455 rows; do not add them into 1,365 genuine observations.
The source snapshot is byte-preserved. Every numerical original, including all 1,578 zero cells, remains unchanged.
All 154 integrity-withheld cells stay NULL. No scores, predictions, source records or historical packages are overwritten.

Only the 170 rows without elapsed task opportunities can receive a missing-only task overlay.
These are hypothetical additional opportunities, not recovered historical measurements or observations at the source cutoff.
Quiz means cannot be filled while preserving real zero attempt counts. Reading means cannot be filled with positive
values while preserving zero duration totals. Those fields therefore remain missing in the ten-column datasets.
Quiz/material/activity experimentation is separate in hypothetical-additions.csv, never merged into protected predictors.

| Scenario | Simulated overlay cells | Remaining missing cells | Distinct numeric profiles |
|---|---:|---:|---:|
| sparse_new_opportunities | 264 | 803 | 262 |
| moderate_new_opportunities | 333 | 734 | 316 |
| dense_new_opportunities | 340 | 727 | 320 |

See source-audit.json and source-cell-audit.csv for confidence-qualified missingness causes.
source_numeric_zero includes legitimate computed empty-evidence counts/totals; it is not always measured inactivity.
No missing score is presumed unrecorded; no absent submission is labeled At-Risk.
The original source cutoff remains source metadata only; synthetic scenarios have no asserted historical timestamp.

## Interpretation and reproducibility
Any apparent coverage/diversity gain is manufactured by assumptions, not evidence of real behavior or more participants.
Distributions are declared priors, not calibrated using full real data, labels, class identity or model predictions.
Scenario changes use common row/component random substreams to compare assumptions without seed search.
All ten feature names are the declared numerical schema. Scenario/origin/group/class/provenance fields are never predictors.
Never describe these files as fully observed system-wide research data or approved supervised training observations.
No classifier training, SVM inference, academic-risk metrics, official grades or synthetic outcome labels exist.
Simulation data should remain private; report-local identifiers are linkable, not proof of irreversible anonymity.

Files: three scenario CSVs; immutable source copy/hash; source audit; cell provenance; distribution, class coverage and
sensitivity tables; quality/reproducibility reports; assumptions; optional OOP proposal; environment and integrity.
Reproduce only into a new directory using the same recorded environment:
```powershell
ml/.venv/Scripts/python.exe -B ml/tools/simulate_systemwide_features.py --output ml/experiments/systemwide-synthetic-feature-simulation-v1-reproduction
```
Reproducibility tests (file-only; no model fitting or database access):
```powershell
$env:PYTHONPATH='ml'
ml/.venv/Scripts/python.exe -B -m pytest ml/tests/test_systemwide_feature_simulation.py -q -p no:cacheprovider
```
