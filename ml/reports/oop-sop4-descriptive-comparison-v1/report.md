# SOP 4 descriptive readiness and performance report

Descriptive comparison of experimental OOPRG_2A and control OOPRG_2B. No model training, risk labels, predictions, inferential tests or database writes.

## Scope and verified source

Local XAMPP database: `lmms_ccs_db_prod_1018`. Audit cutoff: **2026-11-07 18:54:18 Asia/Manila**. A consistent read-only transaction was rolled back. Participant IDs and row-level scores remained in memory only. No individual score, name, email, school ID or grouping secret is exported.

Experiment 1 has 53 experimental and 55 control consented participants assigned and consented before the mapped pre-tests. Quizzes 8/9 are experimental pre/post and 10/11 control pre/post. All have a 20-point denominator and the same learning-topic mapping. These technical consent records do not independently establish signed-consent or institutional approval documentation.

## Participant flow and differential attrition

| Participant stage | Experimental | Control |
|---|---|---|
| Assigned | 53 | 55 |
| Consented before pre-test | 53 | 55 |
| Valid pre-test | 45 | 51 |
| Valid post-test | 29 | 43 |
| Matched pre/post | 26 | 43 |
| Pre-test only | 19 | 8 |
| Post-test only | 3 | 0 |
| Neither | 5 | 4 |
| Missing pre-test | 8 | 4 |
| Missing post-test | 24 | 12 |

| Participation measure | Experimental | Control |
|---|---|---|
| Matched / consented | 49.06% | 78.18% |
| Missing post-test / consented | 45.28% | 21.82% |
| Missing post-test / pre-test completers | 42.22% | 15.69% |

Missing scores remain missing; no nonparticipant receives a zero score. The 69 matched students are the primary analysis. The three experimental post-test-only participants contribute to the all-available post-test summary, not to paired change. Never subtract the two all-available group means as if they were a matched change.

## Primary assigned-group descriptive results

| Group | Measure | n | Mean | Sample SD | Median | Q1 | Q3 | IQR | Min | Max |
|---|---|---|---|---|---|---|---|---|---|---|
| Experimental | Pre-test (%) | 26 | 80.38 | 14.69 | 75.00 | 70.00 | 95.00 | 25.00 | 55.00 | 100.00 |
| Experimental | Post-test (%) | 26 | 83.85 | 7.79 | 85.00 | 80.00 | 90.00 | 10.00 | 60.00 | 95.00 |
| Experimental | Change (pp) | 26 | 3.46 | 12.23 | 0.00 | -5.00 | 15.00 | 20.00 | -15.00 | 30.00 |
| Control | Pre-test (%) | 43 | 86.40 | 14.77 | 90.00 | 85.00 | 97.50 | 12.50 | 45.00 | 100.00 |
| Control | Post-test (%) | 43 | 92.79 | 8.47 | 95.00 | 90.00 | 100.00 | 10.00 | 70.00 | 100.00 |
| Control | Change (pp) | 43 | 6.40 | 14.65 | 5.00 | 0.00 | 10.00 | 10.00 | -20.00 | 55.00 |

| Group | Matched n | Improved n (%) | Unchanged n (%) | Decreased n (%) |
|---|---|---|---|---|
| Experimental | 26 | 12 (46.2%) | 4 (15.4%) | 10 (38.5%) |
| Control | 43 | 22 (51.2%) | 11 (25.6%) | 10 (23.3%) |

Among matched participants, experimental pre-test mean was 80.38% and post-test mean was 83.85%, with a mean paired change of +3.46 percentage points (n=26; sample SD 12.23). Control means were 86.40% and 92.79%, with mean paired change +6.40 points (n=43; sample SD 14.65). The descriptive difference in mean change (experimental minus control) was -2.93 percentage points. This is an observed complete-case class difference, not a causal intervention effect or a significance finding. Only one experimental student had recorded resource engagement before post-test availability. Differential attrition, non-randomized class assignment and unverified assessment equivalence limit interpretation.

## Supplementary all-available scores and attrition context

| Group | Available-score set | n | Mean | Sample SD | Median | IQR | Min | Max |
|---|---|---|---|---|---|---|---|---|
| Experimental | All valid pre-tests | 45 | 79.44 | 14.89 | 80.00 | 25.00 | 45.00 | 100.00 |
| Experimental | All valid post-tests | 29 | 84.31 | 7.53 | 85.00 | 10.00 | 60.00 | 95.00 |
| Experimental | Pre-tests of post-test noncompleters | 19 | 78.16 | 15.47 | 80.00 | 17.50 | 45.00 | 100.00 |
| Control | All valid pre-tests | 51 | 86.27 | 14.55 | 90.00 | 17.50 | 45.00 | 100.00 |
| Control | All valid post-tests | 43 | 92.79 | 8.47 | 95.00 | 10.00 | 70.00 | 100.00 |
| Control | Pre-tests of post-test noncompleters | 8 | 85.62 | 14.25 | 87.50 | 26.25 | 65.00 | 100.00 |

The pre-test-only distributions describe selective post-test noncompletion. They do not recover missing post-tests. No missing-at-random assumption, imputation or numerical penalty is made.

## Recommendation eligibility and exposure

| Evidence (students unless stated) | Experimental | Control |
|---|---|---|
| Valid pre-test below 70% | 10 | 7 |
| Pre-test at/above 70% | 35 | 44 |
| Threshold eligibility unknown: no valid pre-test | 8 | 4 |
| Below-70 participants with matched scores | 6 | 6 |
| Eligible for experimental recommendations | 10 | 0 |
| Generated recommendation records (rows) | 40 | 0 |
| Students with generated records | 10 | 0 |
| Students with display recorded | 6 | 0 |
| Students with opening recorded | 3 | 0 |
| Students with engagement recorded at any time | 3 | 0 |
| Students with generated records before post-test open | 9 | 0 |
| Students with display before post-test open | 4 | 0 |
| Students with timely engagement before post-test open | 1 | 0 |
| Timely engaged students also having matched scores | 1 | 0 |
| Engagement sessions (rows) | 12 | 0 |
| Timely engagement sessions (rows) | 3 | 0 |
| Reported engagement seconds, any time | 71 | 0 |
| Reported engagement seconds, timely sessions | 52 | 0 |
| Sessions after own post-test completion | 5 | 0 |
| Recommendation records after intervention ended | 4 | 0 |
| Recipients with records after intervention ended | 1 | 0 |

Recommendation eligibility requires a mapped pre-test score below 70%, a consented experimental assignment and the original active-experiment access rules. Equality at 70% is not below threshold. The seven below-70 controls did not become intervention-eligible. Generation is not display; display is not resource use or comprehension. These are distinct records, not interchangeable exposure definitions.

Timely engagement is defined conservatively as a recommendation-engagement opening at/after the student’s pre-test completion and strictly before the class post-test becomes available. Any reported duration attached to such a session is a client collection proxy, not verified study time. It is not reconstructed as closed_at minus opened_at. Only one student meets this timing definition; no exposed-student score summary is released and no receiver-versus-nonreceiver effectiveness comparison is attempted.

Four recommendation records were created after the recorded intervention ended; they are retained as an anomaly and excluded from timely exposure. Five engagement sessions occurred after the student’s post-test completion. These cannot explain that earlier score. Control recommendation generation and engagement counts are zero in the examined experiment; offline/peer or ordinary-material exposure remains unknown.

## Calculation and verification rules

- Genuine valid score = non-simulated recorded score with positive total_points, 0 ≤ score ≤ total_points, mapped class assessment and consented roster membership.
- Percentage = 100 × recorded score / recorded total_points. No ML risk labels are read.
- Latest valid attempt by ID is the documented selection rule. There are no repeated student/quiz attempts in the roster, so first/latest choices coincide.
- Change = each matched student’s post percentage minus that same student’s pre percentage. Improved/unchanged/decreased uses exact numerical comparison.
- Mean, median, minimum and maximum use the aggregate score-frequency distributions. Sample SD divides by n−1; n<2 gives NULL SD.
- Q1/Q3 use linear interpolation at positions (n−1)×0.25 and (n−1)×0.75 (type 7); IQR=Q3−Q1.
- Independent SQL counts, sums and squared sums cross-check all matched distributions; SQL direction counts cross-check change categories.
- statistics.stdev is checked against a separate direct sum-of-squared-deviations formula. Mean(post)−mean(pre)=mean(paired change) is verified.
- Full precision is retained in JSON; Chapter 4 tables round displays to two decimal places. No p-values, confidence intervals or significance claims.

## Limitations and unresolved review

- One intact class per condition: intervention and class are confounded; no random allocation evidence was established.
- Experimental post-test attrition exceeds control attrition. Complete-case differences may reflect who remained, not recommendations.
- Recommendations target lower baseline scores; regression to the mean and baseline differences prevent a simple receiver/nonreceiver interpretation.
- Previously audited forms are not identical: 18/20 common normalized pre-test scored items and 17/20 post-test items across classes. Assessment_version is NULL. Parallel-form difficulty/equivalence needs subject-expert review; equal points and topic do not establish equivalence.
- Different quiz schedules and pre/post content can affect score changes. Changes are numerical assessment-score differences, not established learning gains.
- One pre-test finished four seconds after close; the existing application allows an earlier-started attempt to finish. Recorded elapsed time is consistent with that rule, but original start time is not stored independently. That participant has no post-test, so matched results are unaffected.
- No structured exemption evidence was found in the inspected sources. Offline excuses, signed consent and protocol authorization require external review.
- Engagement measures visible-viewer seconds, not attention, comprehension or guaranteed active study. Only one timely recorded user is insufficient for an exposure-effect analysis.
- Current database evidence was captured at the reported audit cutoff; fingerprints detect changes but are not proof of independently immutable event history.
- Findings do not alter or validate ML targets, historical OOP labels, frozen v5 measurements or any deployed model.

## Files and reproduction

source-aggregates.json contains aggregate frequency distributions, participant flow, exposure counts, independent SQL checks and source fingerprints. descriptive-statistics.json, participant-flow.json, score-change.json and recommendation-exposure.json separate the results. chapter-4-tables.md provides the thesis-ready tables and factual interpretation. integrity.json and integrity.sha256 bind all outputs.

The scripts never overwrite existing outputs. To reproduce from the captured aggregates in a NEW directory:

```powershell
ml/.venv/Scripts/python.exe -B ml/reports/oop-sop4-descriptive-comparison-v1/analyze.py --source ml/reports/oop-sop4-descriptive-comparison-v1/source-aggregates.json --output ml/reports/oop-sop4-descriptive-comparison-v1-reproduction
```

To perform a fresh, guarded local read-only extraction, use --collect --php C:/xampp/php/php.exe instead of --source, and a NEW output directory. A changed database produces new fingerprints and must be reviewed; never rewrite this package. Run software-only checks using python -B -m unittest discover -s ml/reports/oop-sop4-descriptive-comparison-v1 -p test_analysis.py.
