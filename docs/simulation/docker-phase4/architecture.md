# Isolation, contracts and source preservation

## Boundary

The administrator's HTTP request retains its original Laravel database connection and existing authenticated session. `LocalSimulationPortal` reads reference experiment/group/subject/program/year settings and **aggregate membership counts**. No real students, names, school IDs, passwords, attempts, scores or consent records are transported.

After a server-held, one-use confirmation, the portal creates a private `web-…` run specification and launches the installed local PHP CLI through Symfony Process using an argument array, not a shell command. Environment overrides are applied **only to the child**. On Apache, the launcher derives the XAMPP executable from the project if `PHP_BINDIR` does not point to its installation. No credentials or exam payload are command-line arguments.

The child uses:

- `DB_CONNECTION=sqlite` and an exact `storage/app/simulation/lmms_ccs_simulation_ui_<run>.sqlite` path.
- Explicit local simulation mode and a separate absent configuration-cache path.
- Array sessions/cache, synchronous queue, non-sending array mailer and random synthetic-only account passwords.
- Four-round bcrypt only for disposable synthetic accounts; no genuine account hashing/configuration is changed.
- A 300-second process timeout with a bounded extended parent execution time.

`SimulationUiWorker` checks the run identifier, action, private specification and exact expected SQLite target before initialization. Existing `SimulationDatabaseGuard` then rejects production/network/ambiguous/cached targets and verifies the environment marker. Current migrations run only on a newly created empty marked simulation database. The parent never calls `DB::setDefaultConnection`, purges its source connection or changes global database configuration.

## Shared logic

`DockerExamImporter` retains its strict default **50-item** parser for historical Docker commands. The web import opts into generic 1–200-item parsing using the same structural code. Normalized manual/imported examinations share `SimulationExamSpecification`: bounded strings/points/choices, correct-key validation, scope/mapping completeness, no overlapping ranges, stable content hash and no implicit content corrections.

`DockerExperimentSimulation` now accepts a web specification, optional purpose/titles and dynamic topic ranges/item counts while retaining old defaults. It creates only new synthetic classes/accounts/topics/resources/experiments and registers ownership in the existing simulation registry. Generic single-phase drafts, mixed question types and variable points reuse the importer and normal scorer.

`DockerPhaseTwoSimulation` reuses original fold-independent software scenario replay (not ML folds), actual `QuizController::submit`, recommendation generation and roadmap engagement controllers. It now groups arbitrary question counts by actual question topic, selects all correct options for select-all items, reconciles weighted scores and verifies dynamic item/topic counts. Legacy Docker profiles and results remain compatible; no existing run is rerun or rewritten.

The web simulation uses deterministic varied score profiles shared across both groups, seeded item choices, optional missing assessments, zeros, unanswered items and mixed gains. Full/partial/no engagement are software scenarios, not observations of real students. Synthetic attempts are marked before the outer transaction commits. Frozen risk labels, the deployed classifier and recommendation eligibility for historical genuine experiments are not modified.

## Privacy and files

Private directory: `storage/app/simulation/ui/<run>/`:

- `specification.json`: confirmed non-sensitive reference configuration plus private examination/options/keys and hashes; never publicly served.
- `operation.lock`: exclusive per-run mutation lock.
- `state.json`: run history/last completed operation metadata.
- `analytics.prepared.json` and `analytics.simulated.json`: separate report snapshots.
- `statistics.prepared.zip` and `statistics.simulated.zip`: separate nine-file ZIPs; preparation is not silently overwritten by simulation.
- `cleanup-preview.json`: owned graph counts; explicit second confirmation required.
- `failure.json`: private bounded diagnostic class/reason, not sensitive predictor payloads or genuine student information.

The uploaded TXT itself is parsed from PHP's temporary upload and is not saved publicly. Editable normalized content remains only in the authorized preview/session/private specification. Source file SHA and normalized content SHA distinguish original content from explicit edits. Data export uses HMAC pseudonyms and the existing data dictionary, missing/zero handling, exposure distinctions and per-file hashes. Preview/results/upload/download responses use `private, no-store`.

Existing app-level authentication and session storage are unchanged. If the normal Laravel installation uses database-backed sessions, its usual authentication/session bookkeeping still applies; the automation itself issues no source business-data insert/update/delete statements. Reference counts are capacity information, not research consent/eligibility.

## Existing archives

`ArchivedSimulationReport` accepts only constrained, real-path-checked `docker-…-statistics-v1` directories. It requires explicit simulation origin and checks all eight CSV hashes from saved metadata. Numeric CSV values are decoded to numbers for existing charts; metrics are not refitted or replaced. It reads saved evidence only and never opens a historical SQLite database. ZIP downloads contain exactly the existing nine files; archived CSV/JSON files stay checksum-identical. Archive GETs do not launch a simulation or worker.

## Authorization and lifecycle

Existing admin middleware plus local/testing and loopback checks protect every action, including uploads, previews, archives, results, ZIPs and cleanup. A remote source database URL/read-write override is rejected. CSRF is retained. IDs supplied by the client cannot redirect an operation into genuine classes: the child allocates its own graph and database.

Legacy source-database synthetic insertion/reset endpoints now fail safely with instructions to use isolated runs. Historical local test data is preserved. Existing Research Experiment creation, consent and status management remain in place; only a compatibility guard omits unavailable optional fields for legacy creation and rejects unsupported genuine opt-in policy.

No ML predictor/target/formula, model artifact, training pipeline, frozen dataset, baseline snapshot or genuine outcome is changed. The reviewed v5 freeze remains in effect. New functionality is simulation automation and presentation, not a new research feature version or protocol approval.
