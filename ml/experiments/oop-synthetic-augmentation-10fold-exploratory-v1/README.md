# Isolated OOP synthetic training augmentation: ten-fold CV

**86 genuine development students; 22 historical holdout students untouched. Not a 455-student supervised experiment.**

| Algorithm | Arm | CV recall | CV F1 | CV BA | CV AUC | Pooled OOF confusion matrix |
|---|---|---:|---:|---:|---:|---|
| logistic_regression | none | 0.2967 | 0.2967 | 0.5723 | 0.5709 | [[46, 8], [23, 9]] |
| logistic_regression | modest | 0.3817 | 0.3163 | 0.4919 | 0.5726 | [[33, 21], [19, 13]] |
| logistic_regression | larger | 0.7550 | 0.4983 | 0.6552 | 0.5844 | [[30, 24], [10, 22]] |
| decision_tree | none | 0.2183 | 0.1944 | 0.4579 | 0.4900 | [[37, 17], [25, 7]] |
| decision_tree | modest | 0.3650 | 0.2767 | 0.5196 | 0.5334 | [[37, 17], [23, 9]] |
| decision_tree | larger | 0.3450 | 0.3119 | 0.4988 | 0.4767 | [[35, 19], [20, 12]] |
| random_forest | none | 0.4150 | 0.4050 | 0.5659 | 0.5752 | [[39, 15], [17, 15]] |
| random_forest | modest | 0.4400 | 0.4317 | 0.5772 | 0.5802 | [[39, 15], [16, 16]] |
| random_forest | larger | 0.4400 | 0.4217 | 0.5721 | 0.6058 | [[38, 16], [16, 16]] |
| gradient_boosting | none | 0.3700 | 0.3362 | 0.4946 | 0.4570 | [[35, 19], [19, 13]] |
| gradient_boosting | modest | 0.3950 | 0.3629 | 0.5154 | 0.4916 | [[36, 18], [18, 14]] |
| gradient_boosting | larger | 0.3950 | 0.3429 | 0.5083 | 0.5526 | [[35, 19], [18, 14]] |
| svm | none | 0.3917 | 0.3488 | 0.6022 | 0.7344 | [[45, 9], [22, 10]] |
| svm | modest | 0.5967 | 0.4302 | 0.6337 | 0.6240 | [[37, 17], [16, 16]] |
| svm | larger | 0.7217 | 0.4878 | 0.6628 | 0.6290 | [[33, 21], [12, 20]] |
| knn | none | 0.5817 | 0.4467 | 0.6530 | 0.6435 | [[40, 14], [17, 15]] |
| knn | modest | 0.6600 | 0.4822 | 0.6821 | 0.6559 | [[39, 15], [15, 17]] |
| knn | larger | 0.6767 | 0.4639 | 0.6690 | 0.6538 | [[36, 18], [14, 18]] |

These are fold means, not holdout results. All seven metrics and population SD are in cv-summary.csv.
All no-augmentation folds reproduce historical baseline metrics within 1e-12 and identical confusion matrices.
Synthetic vectors are experimental interpolation, not extra students or real observed outcomes.
See methodology-and-limitations.md, preprocessing-by-fold.json and synthetic-donor-provenance.csv.
No final candidate is selected; any apparent improvements require adviser review and independent validation.

Reproduce into a new directory only:
```powershell
ml/.venv/Scripts/python.exe -B ml/tools/run_oop_augmentation.py --authorize-training --output ml/experiments/oop-synthetic-augmentation-10fold-exploratory-v1-reproduction
```
