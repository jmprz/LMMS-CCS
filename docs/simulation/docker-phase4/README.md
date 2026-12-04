# Phase 4: experiment automation in Local Quiz Simulator

**Local software simulation only — NOT RESEARCH DATA.** No actual student experiment, model training or inferential tests were performed.

## Open the familiar interface

Sign in using your **existing administrator account on the normal local LMMS website**, then choose **Local Quiz Simulator** from the existing sidebar. With this installation's configured URL, the page is:

`http://localhost:8000/admin/local-quiz-simulator`

Use the address/port where you normally run LMMS if different. No separate simulation website or synthetic-account login is required for this workflow. Do not enter the Phase 3 synthetic credentials into the normal website. Administrator authentication, activation, CSRF protection, local/testing environment and loopback access are required.

If your normal development server is not already running, start it in a fresh terminal using your normal local environment:

```powershell
C:/xampp/php/php.exe artisan serve --host=127.0.0.1 --port=8000
```

Do not carry over `LMMS_SIMULATION_ENABLED`, simulation `DB_DATABASE`, or configuration-cache overrides from a Phase 2/3 launcher shell. The new page intentionally rejects an inspection-only simulation-site context. Do not change `.env` to point the genuine application at a synthetic database.

## Researcher workflow

1. **Research Experiment → New Experiment:** continue using the existing module for the intended reference name/description, assigned experimental/control classes, recommendation threshold, schedules, consent and status management. The simulator does not activate, complete or modify that source experiment. An existing study can be used only as a reference; copying its settings does not authorize new genuine research participants.
2. **Local Quiz Simulator:** select the reference experiment and its two already-assigned groups. They must represent the same subject, with one experimental and one control condition. The UI never invents genuine group assignments.
3. Choose **Manual question entry** or **Import from TXT**. TXT uses 1–200 consecutive numbered questions, four A–D choices and a Markdown answer-key table, including multiple pairs per row. UTF-8 and Windows line endings work. Set imported points, choose the private file and click **Validate and Preview TXT**.
4. Review filename, question/choice/key counts and possible points. The imported wording and choices remain unchanged. Edit explicitly when needed. Manual multiple-choice, true/false and select-all remain available, with editable points/choices. Explicit True/False replacement is a separate button, so original choices are not silently overwritten.
5. Choose **Legacy quiz-level composite** or **Question-level topics**. For question mapping, select a scoped topic or enter a new name and explicitly allow missing scoped topics to be created **inside the isolated replica**. Existing incompatible/global legacy topic names are rejected for question mapping; they are not silently retagged in the source database.
6. Assign topics individually or with nonoverlapping number ranges. For Docker: 1–10 Fundamentals; 11–20 Images and Containers; 21–30 Commands; 31–40 Storage and Networking; 41–50 Dockerfile and Docker Compose. Use full standardized names. Mapping completeness is displayed and required before preview. At most ten topics are supported per simulation.
7. Set **Pre-test only**, **Post-test only**, or **Both**; titles, time limit and future pre/post opening/closing windows. Both creates four identical-content assessments; single-phase purposes create two isolated drafts. The original per-student deterministic question/choice shuffling is retained, not replaced by a new randomization policy. All four schedules remain explicit even for a single-phase draft; no absent assessment is fabricated.
8. Select **All student-role reference memberships** (counts only) or custom synthetic counts, 2–100 per group. Zero/missing reference counts require a deliberate custom choice. Set seed and optional missing-assessment / mixed-engagement scenarios. The same deterministic varied profile sequence is used for both groups; experimental superiority is not built in.
9. Click **Preview Configuration**. No quiz, participant or attempt records are created at this stage. Review the exact content, correct choices, topics, totals, counts, purpose and warnings. Uploaded raw/source and edited normalized hashes are tracked separately. Normal application session/CSRF handling remains unchanged.
10. Confirm **Create Isolated Draft Assessments**. This creates a new uniquely named run and isolated SQLite database. It does **not** simulate attempts. The reference experiment remains unchanged. The source schema need not contain the optional Phase 2 topic fields.
11. On the new run page, explicitly confirm **Run Isolated Simulation**. Paired simulation requires Both phases. Single-phase drafts remain inspectable/exportable without manufacturing a missing counterpart. Real submission/scoring and topic/recommendation services handle the synthetic item answers.
12. Inspect embedded results, charts, participant filters, sorting, pagination, topic details, missingness, eligibility and recorded engagement. Generation, display, opening and recorded duration are separate evidence. No ML inference runs.
13. Click **Export statistician package** to download a `SIMULATION-…-statistics.zip` containing the existing nine statistical files. Resource mappings in this generic web rehearsal are clearly identified `example.invalid` software-test placeholders, not approved genuine learning content. Do not claim that accessing one proves comprehension or intervention effectiveness.
14. Use **Run History** to revisit results. Verified Phase 2/full-class nine-file archives are also available read-only using your existing admin session. Their CSV hashes are checked; their databases are never opened by the archive viewer. Older Phase 1 two-file outputs remain in their original location/runbook and are not fabricated into nine-file packages.

## Cleanup and failure handling

For web-created runs, click **Preview Cleanup**, review the owned graph, enter the exact run ID and confirm removal. Only that isolated run is removed from its database. Prepared/simulated statistical snapshots and the cleaned-run history remain available. Historical CLI archives have no cleanup controls in this interface. Old genuine-database `[LOCAL TEST]` records are not silently migrated, rewritten or deleted.

Duplicate run creation is prevented by a one-use confirmation token and exclusive new directory. Duplicate simulation is rejected. Concurrent actions on one run are locked. Assessments are generated transactionally in the isolated database; failures cannot redirect work into the reference database.

If an operation fails, do not assume it completed or press Run repeatedly. Read the UI warning and private `storage/app/simulation/ui/<run>/failure.json`; inspect the isolated registry state before recovery. Results may show the last completed report snapshot. Database execution and report-file publication are separate steps, so a reporting I/O failure after a successful isolated transaction requires technical review, not automatic re-simulation. No database-wide cleanup is offered. Temporary failures do not justify weakening guards.

## Actual local schema and authentication findings

The genuine local reference copy was confirmed as `lmms_ccs_db_prod_1018` on local XAMPP (`C:\xampp\mysql\data\`). A read-only check found that its optional `learning_topics.subject_key`, experiment policy and question-topic columns are absent. No migrations were run on it.

The simulator reads legacy references without those fields. Existing New Experiment legacy draft creation now omits unavailable optional policy columns. Genuine question-topic policy selection is disabled/rejected until its reviewed migration is installed through a separately authorized deployment. Selecting question topics **inside this isolated simulator** remains supported because only its new SQLite database receives current migrations. Frozen v5 definitions are unchanged.

The reported old-site login difficulty did not reproduce: the retained full-class admin and professor both authenticated normally on port 8878 and received analytics HTTP 200. Those synthetic accounts belong only to that isolated database and are expected to fail on the genuine website. The earlier simulation-only professor redirect/cookie correction remains intact. The new embedded flow removes the second-login requirement; it does not bypass authentication or reset genuine passwords.

## Manual verification still required

Automated route, process-isolation, scoring, export, full-class, JavaScript and build checks passed. Visually inspect the real browser's file chooser, editable question preview, topic range feedback, confirmation, run progress, charts, responsive layout, keyboard operation and ZIP download. No authenticated real-admin browser session was impersonated, and visual browser verification is not claimed. Source UI assets use existing LMMS styles; build verification output is private, not a production deployment.
