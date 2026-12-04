# Chapter 4 — Answers to the Sub-Problems

## Answer to sub-problem 1: Machine-learning algorithm performance

Among the six original unweighted baseline classifiers, K-Nearest Neighbors was the most suitable under the stated recall and balanced-accuracy emphasis. It recorded mean recall of 58.17%, balanced accuracy of 65.30% and F1-score of 0.447. In the separate expanded Policy B comparison, the tuned SVM + SMOTE configuration (RBF, C=2, gamma=scale) was conditionally preferred for a recall-prioritized balanced trade-off: recall was 74.67%, balanced accuracy 66.82% and F1-score 0.492. These are different comparison scopes; SMOTE is not a seventh algorithm. The expanded preference still requires adviser acceptance of the trade-off and SMOTE methodology. Large fold variability and prior holdout inspection prevent a statistical-superiority or fresh-independent-validation claim. The deployed historical model is unchanged.

## Answer to sub-problem 2: Predictor contribution

For the ten-fold selected SVM + SMOTE configuration, late_submission_count had the largest mean balanced-accuracy decrease when permuted (10.12 percentage points), followed by quiz_attempt_count (6.87 points). Their mean recall decreases were 14.68 and 7.91 points, respectively. All ten predictor results are shown in Table 4.2. These values describe this model’s validation-score sensitivity to marginal shuffling; they are not percentages of risk explained, coefficient effects or causal educational contributions. Substantial fold dispersion, missingness and correlated inputs limit the stability and interpretation of the ordering.

## Answer to sub-problem 3: Experimental and control assessment comparison

Among matched pairs, the experimental group’s mean score changed from 80.38% to 83.85% (+3.46 percentage points; sample SD 12.23; n=26). The control group changed from 86.40% to 92.79% (+6.40 points; sample SD 14.65; n=43). Improved/unchanged/decreased counts were 12/4/10 and 22/11/10, respectively. The full consented groups contained 53 experimental and 55 control students, with 24 and 12 missing post-tests. Ten experimental participants had generated recommendations, but only one had recorded engagement before post-test opening; control counts were zero. These observed differences do not demonstrate recommendation effectiveness because class assignment, participation, assessment differences and exposure are not controlled sufficiently for a causal conclusion. Missing scores remain missing.
