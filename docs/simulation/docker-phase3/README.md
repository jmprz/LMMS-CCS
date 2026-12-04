# Full-class Docker simulation — NOT RESEARCH DATA

Verified 19 November 2026. Run: **docker-fullclass-v1**. This is a software rehearsal, not a genuine experiment or statistical finding.

## Reference population and isolation

Read-only verification confirmed `.env` and uncached Laravel configuration use MySQL `127.0.0.1:3306`, database `lmms_ccs_db_prod_1018`. The server reported `C:\xampp\mysql\data\` and port 3306 before aggregate queries were allowed. No genuine database writes were made.

| Available genuine class | Active | Current enrolled student-role memberships |
| --- | --- | ---: |
| SYSADM_4A | Yes | 58 |
| SYSADM_4B | Yes | 51 |
| SYSADM_4C | Yes | 58 |

All are BSIT, fourth-year Systems Administration and Maintenance. Counts mean distinct student-role users in `class_student`; they do not establish consent or intervention assignment. No student identities or records were extracted.

The simulation uses **58 experimental and 51 control synthetic accounts** to exercise the two observed class capacities. This does **not** assign SYSADM_4A, 4B or 4C a real experimental/control condition. Its class codes are new run-prefixed SIM codes, year level 4, program BSIT and synthetic sections E/C. No names, school IDs, passwords, assessments or enrollment rows were copied from genuine students. The 55-person fallback was unnecessary.

Dedicated database: `storage/app/simulation/lmms_ccs_simulation_docker_fullclass_v1.sqlite`. Both previous simulation databases and reports are retained unchanged. No genuine experiment was activated. The new synthetic experiment is active only inside this marked isolated SQLite environment.

## Open the already completed simulation

The verified server is available at **http://127.0.0.1:8878/login** while its process remains running. If it has stopped, run from the project root in a dedicated PowerShell terminal:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action serve
```

Do not start a second server on the same port. It binds only to loopback. Never use `--host=0.0.0.0`, a public tunnel, or public MySQL access for this rehearsal. The launcher sets process-local environment variables, a separate cookie name and file sessions; it does not edit `.env` or production configuration.

Use **school ID**, not email:

| Role/case | School ID |
| --- | --- |
| Administrator | SIM-docker-fullclass-v1-admin |
| Professor | SIM-docker-fullclass-v1-professor |
| Experimental: full engagement | SIM-docker-fullclass-v1-experimental-0 |
| Experimental: no engagement | SIM-docker-fullclass-v1-experimental-1 |
| Experimental: partial engagement and zero pretest | SIM-docker-fullclass-v1-experimental-6 |
| Experimental: missing posttest | SIM-docker-fullclass-v1-experimental-8 |
| Control | SIM-docker-fullclass-v1-control-0 |

The dedicated simulation-only password and the complete sample credentials are in **`storage/app/simulation/docker-fullclass-v1-login-details.txt`**. Open that local ignored file. Do not share it with the statistician, commit it, or use the password for genuine accounts. The password is generated simulation infrastructure, not a password copied from a real user.

Navigation:

1. Admin: Research Experiment → select `[SIM docker-fullclass-v1]` → Results. Direct page: `http://127.0.0.1:8878/admin/research-experiments?experiment=1`.
2. Admin/professor shared results: `http://127.0.0.1:8878/experiment-statistics/1`. Professor login redirects there. Existing professor class page also has an Experiment Results link.
3. Students: `http://127.0.0.1:8878/student/learning-roadmap`. Control students do not receive the intervention. An experimental student with no engagement may still have generated/displayed recommendations; these are separate states.
4. On analytics, use **Export statistician package**, or `http://127.0.0.1:8878/experiment-statistics/1/export` while logged in as admin/owning professor. Students receive 403.

The website is inspection-only apart from authentication and existing roadmap display bookkeeping. Normal submission/engagement mutations are blocked there; deterministic activity is created by the guarded CLI. A prominent simulation banner is shown. No Python inference or risk evaluation is triggered by this workflow.

## Commands used and safe lifecycle

```powershell
# Performed: validate source, initialize NEW simulation DB, preview setup, setup, run, export.
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action validate -DryRun
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action init
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action setup -DryRun
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action setup
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action run
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action results -Export

# Performed: run-specific cleanup preview only. Completed run remains available.
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action cleanup -DryRun

# Only when finished inspecting and deliberately removing THIS synthetic run:
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-fullclass.ps1 -Action cleanup
```

Do not repeat setup/run/export for the completed identifier: duplicate runs or report directories fail safely. For another rehearsal, supply a **new** `-Run` and retain its separate report directory. Configuration is `fullclass.json`; make a separate reviewed copy for a different scenario and use the extended Phase 2 launcher’s `-Config`, `-DatabaseName` and `-Port` options with a safe simulation filename.

**Shutdown:** press Ctrl+C in the terminal where you launched `-Action serve`. Shutdown does not delete data. For the agent-started instance from this verification, the listener was PHP PID **22372**, executable `C:\xampp\php\php.exe`, started 19 November 2026 11:27:35. If stopping it outside that terminal, first run `netstat -ano -p TCP` and `Get-Process -Id 22372` and confirm that exact process still owns **127.0.0.1:8878**; then `Stop-Process -Id 22372`. Do not use a blanket PHP-process kill, and do not reuse the PID after it changes. The earlier Phase 2 listener/database is separate and must not be stopped or cleaned up accidentally.

## Statistician package

Ready ZIP: `storage/app/simulation-reports/SIMULATION-docker-fullclass-v1-statistics.zip`.

Extracted files: `storage/app/simulation-reports/docker-fullclass-v1-statistics-v1/`:

- participant_scores.csv
- assessment_scores_long.csv
- item_responses.csv
- topic_scores.csv
- recommendation_engagement.csv
- group_summary.csv
- participation_status.csv
- data_dictionary.csv
- metadata.json

ZIP SHA-256: `d922a1147945f1e8ebc39eb28ec665d5e7fecbe13aaa576673bfc0cc9627e554`.

The ZIP contains exactly these nine files, no credentials or student lookup. Metadata identifies simulation origin, source examination/configuration hashes, seed, policy, time zone and per-CSV hashes. Keep metadata and this simulation notice with any individually shared CSV. These files are suitable for checking data layout/analysis plans, **not** reporting empirical recommendation efficacy, p-values or genuine participant counts.

## Remaining manual browser checks

Authenticated HTTP and JavaScript checks passed; no visual browser automation was available. Manually inspect desktop/mobile layouts, seven charts and legends, scrolling, search/filter/sort controls, all 11 participant pages, topic details, keyboard operation, banners, downloaded ZIP and sample roadmaps. No claim of graphical screenshot verification or multi-user concurrent load testing is made.
