# Interpretation: measured profiles, not academic-risk groups

The analysis cannot separate genuine learning behavior from measurement and opportunity differences.
Numeric centroid differences describe the recorded indicators; they do not establish ability, diligence or causal mechanisms.

| k | Class association NMI | Missingness-pattern NMI | Withholding NMI | Same-cluster repeated pairs / all repeated pairs |
|---|---:|---:|---:|---:|
| 2 | 0.1412 | 0.2754 | 0.0008 | 15/15 |
| 3 | 0.1467 | 0.2775 | 0.0037 | 15/15 |
| 4 | 0.1980 | 0.3107 | 0.0593 | 15/15 |

These are post-hoc associations, not risk accuracy, statistical significance or independent validation.
A zero in class coverage can mean no recorded opportunity/evidence, while a missing average is not a measured zero.
The two withheld quiz columns can create a completion-related imputation pattern even though no flags enter X.
Repeated students are retained once per class, so their class-specific measurements can occupy different clusters.

## Principal component coefficients
- PC1: activity_count (+0.467), material_session_count (+0.458), materials_accessed (+0.454), reading_total_seconds (+0.313).
- PC2: reading_total_seconds (+0.576), reading_avg_seconds (+0.548), quiz_attempt_count (-0.345), late_submission_count (-0.340).

## Cluster descriptions from standardized centroids
Largest absolute centroid coordinates are descriptive, not feature importance or causal explanations.
- k=2, Cluster 1, n=286: materials_accessed -0.76 SD, material_session_count -0.59 SD, activity_count -0.48 SD.
- k=2, Cluster 2, n=169: materials_accessed +1.29 SD, material_session_count +0.99 SD, activity_count +0.82 SD.
- k=3, Cluster 1, n=158: materials_accessed +1.29 SD, material_session_count +0.96 SD, activity_count +0.78 SD.
- k=3, Cluster 2, n=285: materials_accessed -0.77 SD, material_session_count -0.59 SD, activity_count -0.48 SD.
- k=3, Cluster 3, n=12: reading_avg_seconds +5.20 SD, reading_total_seconds +4.88 SD, material_session_count +1.40 SD.
- k=4, Cluster 1, n=27: task_avg -3.89 SD, late_submission_count +1.24 SD, quiz_attempt_count -0.53 SD.
- k=4, Cluster 2, n=266: materials_accessed -0.77 SD, material_session_count -0.59 SD, activity_count -0.54 SD.
- k=4, Cluster 3, n=11: reading_avg_seconds +5.32 SD, reading_total_seconds +5.17 SD, material_session_count +1.51 SD.
- k=4, Cluster 4, n=151: materials_accessed +1.28 SD, material_session_count +0.97 SD, activity_count +0.78 SD.

See class-cluster-diagnostics.csv, class-feature-coverage.csv and cluster-missingness-diagnostics.csv before attaching educational meaning.
No academic-risk names should be assigned. Source duration verification and non-consenting operational scope limit generalization.
