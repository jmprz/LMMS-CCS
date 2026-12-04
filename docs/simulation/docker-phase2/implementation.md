# Implementation and compatibility

## New opt-in policy

`QuestionTopicPersonalizationService`, policy `question-topics-v1`, is separate from ML classification. Existing experiments with null policy continue through the existing quiz-level recommendation path. The v5 feature service/configurations and deployed classifier are unchanged; new question results do not become ML predictors or labels.

The additive migration provides nullable question topic/content-key/original-number fields, nullable response snapshots and answered flag, a nullable experiment policy JSON, and `quiz_topic_results`. No historical backfill is performed. Legacy answered status remains unknown. Subject-scoped topics are required for new question mapping; the professor must own the topic or it must be admin-owned with the exact canonical subject scope. Global legacy topics remain available for quiz-level mapping.

Admin topic creation accepts optional canonical `subject_key`; existing topic edit does not silently clear it. The existing quiz create/edit forms now offer optional question topic selection. Questions cannot be edited after attempts; new topic names/settings used in historical item evidence are locked. New opt-in experiment settings/mappings are locked once mapped attempts exist. Quiz-level historical retagging retains its existing legacy behavior and does not regenerate recommendations.

The importer retains one complete examination and verifies question text, options, points and keys against the original. It binds identical copies to content-derived item keys and original numbers. Phase 2 validates complete exact Docker ranges and subject ownership before import. Four copies remain intact, not five split quizzes.

## Recommendation calculation

For a consented mapped participant in an active opt-in experiment:

1. Validate all item responses, topic snapshots, positive denominators and reconciliation with the stored total score.
2. Calculate per-topic percentage = 100 × summed earned points / summed possible points. Store topic evidence for pre/post and both groups; this does not deliver an intervention.
3. Only mapped pretests in enabled experimental groups and the intervention window qualify for recommendation generation.
4. Overall percentage rounded to two decimals must be strictly below configured overall threshold (default 70). Topic percentage must be strictly below configured topic threshold (default 70). Equality passes at either boundary.
5. Reuse existing matching: classroom professor-tagged materials from that class, or approved library resources with matching subject/program/topic. Simulation resources are explicitly approved configuration entries; one topic deliberately has none.
6. Existing recommendation uniqueness prevents duplicates. Weak topic results exist independently of resource delivery. Roadmap feedback distinguishes missing approved matching resources.

Invalid/incomplete mapping rolls back topic results/recommendations. The assessment remains scored; submission JSON and completion UI explain that recommendations could not be verified. The isolated simulator treats that warning as a failed verification and rolls back its entire run. No incomplete mapping silently produces a composite-topic substitute.

## Analytics and exports

`ExperimentAnalyticsService` bulk-loads mapped attempts, item details, recommendations, sessions and topic results. It replaces nonportable `GROUP_CONCAT ... ORDER BY ... SEPARATOR` and multiplying SQL joins in the existing admin results implementation. It uses the latest valid, non-simulated, timely consented attempt per unambiguous class/phase mapping for genuine reporting. Simulation attempts are included only when the strict simulation environment is enabled and verified.

Missing/ambiguous mappings stay missing with metadata warnings. All assigned participants remain in flow/participation outputs; scores require current consent and consent recorded before the attempt. Declined/withdrawn/pending participants do not receive numerical outcome extraction. Historical authorization revisions still need protocol review: this service does not manufacture an audit trail that the source never recorded.

Matched gains require both valid assessments and strictly later posttest completion. Assessment percentages, raw scores and raw-score changes remain separate. Sample SD uses n−1, not population SD or confidence intervals. No inferential tests run.

The existing admin Results section includes the new compact analytics partial, seven Chart.js figures and searchable/filterable/sortable/paginated pseudonymous participant records with topic details. The shared read-only route `/experiment-statistics/{experiment}` lets an admin or a professor owning **all** mapped classes view the same results. `/export` produces a temporary nine-file ZIP deleted after response delivery. Students and other professors are forbidden. No inference or recommendation generation occurs in analytics GETs.

## Files changed for Phase 2

- New migration above; models `Question`, `QuizAttemptDetail`, `LearningTopic`, `ResearchExperiment`.
- New services `QuestionTopicPersonalizationService`, `ExperimentAnalyticsService`, `DockerPhaseTwoSimulation`.
- Existing `DockerExamImporter`, `DockerExperimentSimulation`, `DockerResearchSimulation`, `config/research_simulation.php` extended; previous composite mode preserved.
- Existing `LearningRecommendationService`: opt-in dispatch only; legacy path preserved.
- Existing `QuizController`, quiz create/edit and student attempt views: mapping validation, response snapshots, immutable edits, explicit processing warning.
- Existing `LearningRoadmapController` and roadmap view: authorized weak-topic/resource-gap feedback.
- Existing admin topic controller/view: scoped creation and historical question-topic protection.
- Existing admin experiment controller/view: policy controls, shared portable analytics; new statistics controller/partial/wrapper, JS and protected routes.
- Existing professor classroom view: results link.
- New `IsolatedSimulationBrowser`, registered in `bootstrap/app.php`; new guarded PowerShell launcher.
- Existing `research-ml/evaluation-context`, `indicator-modal-content`, `monitoring-dashboard` views: restored missing notices only.
- New `DockerPhaseTwoTest.php`, `tests/js/experiment-statistics.test.cjs`, and this documentation directory.

Other pre-existing working-tree changes were preserved. In particular, the earlier local inference, dashboard, simulation safety provider and research files were not discarded or reset.

## Five monitoring failures

The evaluation-context partial contained only its PHP setup without the warning/context markup. The modal omitted that context and limited-evidence notice, and the dashboard lacked its unsupported-subject banner. These were real presentation omissions. Restoring those notices resolved the existing tests without weakening assertions. The targeted monitoring tests passed (19 tests / 290 assertions); final full-suite verification also includes them.
