# Phase 5 local production-readiness results

Date: 2026-11-26 (Asia/Manila). Branch: `codex/goemotions-hybrid-local`.

Local engineering preparation is complete; production approval is **not** established. No SSH, production database access, deployment, production merge, model retraining or research-dataset modification was performed. The existing working tree includes earlier accepted changes; this report lists only this phase's changes.

## Architecture and compatibility findings

Laravel authenticates and scopes student requests/persistence and admin consent-filtered aggregates. The internal authenticated Flask wrapper (`phase4a_secure_api:app`) runs the existing six-class classifier, GoEmotions INT8 ONNX and hybrid fusion; bounded conversation/context handling supplies the existing Gemini response path or transparent local fallback. Independent safety/referral controls remain separate from emotion predictions. The authoritative 35-emotion taxonomy and both weight files remain unchanged. Mapped/derived categories are not newly claimed to be trained direct outputs.

Observed workstation: Windows, PHP 8.3.30, Python 3.13.15, Node 24.14.0, npm 11.9.0. Exact observed ML package versions are in `deploy/hybrid/requirements-local-validated.txt`; model file identities are in `deploy/hybrid/model_assets.json`. Local Flask/PyTorch/Transformers/ONNX Runtime versions were exercised, not just inferred from requirements.

The root `magirem.nginx` is legacy HTTP-only configuration containing an older IP, release root and unverified PHP 8.5 FPM socket. Existing deployment scripts include immediate forced migrations and are not a safe unreviewed release procedure. New templates are separate under `deploy/hybrid`; none was installed. Linux, nginx, Gunicorn, systemd and target AWS resource behavior were not available for execution on this workstation. No current server specification is certified from historical chat messages. Local MySQL was not contacted because an explicitly disposable MySQL database was not verified.

## Corrected defects

- Concurrent first ONNX requests could initialize more than one session. Initialization now uses a lock and publishes readiness only after tokenizer/labels are ready. A failed initialization can retry without a half-ready session.
- Configured label order is retained after validating the model label set, preventing score-to-label mismatches for otherwise valid asset orders.
- Added configurable CPU thread limits without changing normal default thread behavior. Added an explicit local primary-model path override and locked primary singleton initialization.
- Added fail-closed SHA-256/size release verification for all required assets, optional ONNX runtime checksum verification, and service-preflight checks for internal secrets and offline settings. No weights were modified or downloaded.
- Health information now distinguishes actual primary-model loading, GoEmotions configuration/loading, and provider configuration. It no longer unconditionally reports ML as available. Provider configuration alone is not called network health.
- Removed unnecessary identity information from greeting logs and restricted selected memory/hybrid exception logs to exception types.
- Added no-store middleware for authenticated web/login/logout/AI responses. Existing private no-store responses retain their cache directives; this compatibility adjustment was verified by the full suite. Session/CSRF protections were not bypassed.
- Hybrid schema rollback now removes its indexes before dropping indexed metadata columns. Synthetic historical records survive its down/up/idempotent-up checks.
- Notification JavaScript test DOM fixtures now implement the event/removal/style behavior used by the production handler. No production notification behavior was changed for that fixture fix.

## Actual local benchmarks

Fresh Phase 5 actual-model run: `.codex/phase5-preflight.json`. Synthetic functional input, not a labeled scientific dataset. Five sequential warm calls and four calls using two threads; no predictive accuracy is inferred.

| Measurement | Observed |
| --- | ---: |
| Required asset bytes, weights plus tokenizers/configuration | 460,828,487 |
| Cold imports/model loading plus first hybrid inference | 13,821.45 ms |
| First combined inference inside that startup | 863.27 ms |
| Warm combined inference mean | 133.51 ms |
| Two-thread/four-request wall time | 480.81 ms |
| Process CPU time across those concurrent calls | 5,343.75 ms |
| Process RSS after benchmark | 967.48 MiB |

CPU time aggregates work across threads, not utilization percentage or per-user CPU cost. RSS is process memory, not total server RAM or peak host usage. Required files alone are not total disk requirements: Python wheels, PHP/Node artifacts, backups and writable state need additional space.

Accepted Phase 4B local HTTP measurements remain in [PHASE4B_LOCAL_RESULTS.md](PHASE4B_LOCAL_RESULTS.md): quiet warm full Laravel API mean 560.01 ms, database timing mean 37.54 ms, Flask RSS 980.50 MiB, PHP peak 28 MiB; cold import/startup 74,786.04 ms. These are prior actual local measurements, not rerun Phase 5 HTTP values or AWS benchmarks. Cold-start variation is substantial. Missing-provider timings do not represent Gemini generation latency.

Both models demonstrably load together locally. ML alone used roughly 1 GiB; therefore a 1-GiB all-in-one server is not supported by this evidence. There is no measured complete-host minimum or throughput/SLA guarantee: provision headroom for OS, PHP-FPM, MySQL, queue workers and concurrency, then measure on staging. One model worker avoids multiplying model RAM. Thread defaults in the staging template are conservative options, not a proven optimization or before/after speedup.

## Regression and security verification

| Check | Actual result |
| --- | --- |
| Full Laravel suite | 454 passed, 3 skipped; 4,126 assertions; 70.19 s |
| Full Python unittest discovery | 204 run, OK, 1 skipped; 67.133 s |
| JavaScript suite | 58 passed, 0 failed |
| Vite production build | Passed; 2,978 modules, 32.17 s |
| Disposable migration/preservation and SQLite backup/restore tests | Both passed within the Laravel suite |
| Real offline primary + ONNX smoke/concurrency | Passed; manifest verified |

Laravel evidence: `.codex/phase5-laravel-final.log`. JS/build evidence: `.codex/phase5-js-final.log`, `.codex/phase5-build.log`. Python final run used stdout/stderr capture and returned success; unittest's skip remains a skip, not a verified feature. Legacy Python discovery also prints a failed launch probe for a missing root-level `unified_ml_api_with_model.py`; that probe is not an actual end-to-end success and does not invalidate the counted unittest result. Accepted Phase 4B authenticated HTTP/browser evidence is documented separately; no new browser redesign was performed.

The full suites cover account/authentication, review authorization, private media, counselor/student scope, consent, small-group analytics suppression, insights, historical data, chat/safety/provider failure behavior and appointments. Disposable Laravel tests explicitly require SQLite `:memory:`. The backup test restores synthetic rows to temporary SQLite databases and removes them. This verifies application behavior in SQLite, not live MySQL backup readiness or exhaustive penetration testing.

Build warnings remain: dependency `use client` directives ignored, a botanical linework URL left for runtime resolution, and a large community chunk. The build succeeded; these warnings do not establish ideal mobile performance. Existing branding and modules were not redesigned.

No configured local Gemini credential was available. Existing provider/fallback tests use synthetic mocked responses for provider boundaries, including timeout/empty/malformed failures; they do not prove live provider access or professional conversational quality. The current provider path is Gemini despite older Ollama-named helpers; no silent new provider or Ollama download was introduced. Keep external processing disabled until institutional authorization, consent, data minimization and provider privacy requirements are approved.

Lightweight operations use loopback health, loaded-model flags, restricted existing technical timing/provenance logs, systemd resource accounting and database CLI checks. There is no claimed hosted alert delivery or measured alert baseline. Do not log text, prompts, journal contents, credentials or identities to calculate failure/fallback counts. Restrict journal/application logs and retain only needed diagnostics.

## Database and rollback findings

The hybrid migration is additive, indexed and compatible with legacy rows in disposable SQLite. Its own down/up roundtrip and a second up preserve the synthetic original text/response. Feature disabling retains records and columns. A separate SQLite backup/restoration preserves record count.

An unrelated older `users_google_id_unique` rollback failed when rolling down the entire migration history in SQLite. Blanket schema rollback is not approved; no unrelated legacy schema rewrite was made. Prefer flags and previous-code-release rollback. Never run destructive fresh migrations on existing data. MySQL DDL compatibility/locking, restore permissions, encrypted backup storage and coordinated queue/state restoration require a dedicated staging rehearsal. The [release procedure](../deploy/hybrid/README.md) gives the sequence and safe rollback steps.

## Phase 5 changed files

- `ml_service/goemotions_classifier.py`
- `ml_service/trained_emotion_classifier.py`
- `ml_service/unified_ml_api_with_model.py`
- `ml_service/deployment_preflight.py`
- `ml_service/test_deployment_loading.py`
- `app/Http/Middleware/PreventSensitiveCaching.php`
- `bootstrap/app.php`
- `database/migrations/2026_11_25_000000_add_goemotions_hybrid_metadata_to_emotional_entries.php`
- `tests/Feature/HybridMigrationReadinessTest.php`
- `tests/Feature/SensitiveResponseCachingTest.php`
- `tests/js/notification-center.test.mjs`
- `deploy/hybrid/model_assets.json`
- `deploy/hybrid/staging.env.example`
- `deploy/hybrid/magirem-ml-staging.service`
- `deploy/hybrid/nginx-staging.conf.example`
- `deploy/hybrid/requirements-local-validated.txt`
- `deploy/hybrid/requirements-linux.in`
- `deploy/hybrid/README.md`
- `docs/PHASE5_PRODUCTION_READINESS.md`

Local `.codex/phase5-*` test/benchmark artifacts are evidence, not deployment contents. Research expressions, human annotation workbooks, taxonomy and weights were not edited. No `.env` credential is a deliverable.

Final hygiene checks: recognizable Google/AWS/GitHub key and private-key patterns produced zero findings in this phase's source/package files and Phase 5 logs. This is a limited pattern check, not a comprehensive secret audit. `.env` has no tracked diff. PHP lint, Python compilation, final model checksum verification and `git diff --check` passed (existing CRLF normalization warnings only). The two isolated Phase 5 SQLite memory fixtures each contained one synthetic test memory; both temporary databases were removed. Original memory databases were not touched.

## Remaining release gates

- [ ] Resolve, audit and hash-lock Linux dependencies; validate CPU wheels and PHP extensions on the actual target.
- [ ] Inspect actual AWS RAM/CPU/disk/service configuration and benchmark complete staging workloads with headroom.
- [ ] Validate systemd sandbox/writable paths, nginx/TLS/FPM, restart behavior and application/request timeout alignment on Linux.
- [x] Rehearse isolated MySQL migration and backup restoration with synthetic data (Phase 6A). A target-host coordinated state/application-key restoration rehearsal remains required.
- [ ] Review dependency vulnerabilities and secret scanning with institutional tooling; a local pattern check is not a certification that no secret can exist.
- [ ] Approve institutional external processing/privacy, then test an authorized live provider using synthetic text only.
- [ ] Complete independent human annotation/professional validation; no scientific accuracy or clinical readiness is claimed here.
- [ ] Review staging browser journeys, alerts, privacy suppression and rollback with flags initially OFF.
- [ ] Obtain explicit deployment approval. No deployment or production modification occurred in this phase.

## Phase 6A follow-up: isolated Linux and MySQL validation

2026-11-26, same local branch. No production database, website, SSH, paid AWS provisioning, merge or deployment was used. Docker Desktop supplies an isolated Linux environment; the application source copy excludes `.env`, original database files, uploads, sessions, logs and research reviewer data. Only synthetic fixtures are created. These are local Linux results, **not AWS staging certification**.

### Completed checks and actual findings

| Check | Evidence/result |
| --- | --- |
| Linux PHP/Composer platform | Debian 13, PHP 8.4.27; Composer platform requirements passed |
| Full Linux Laravel regression | 457 total, 454 passed, 3 skipped; 4,137 assertions; 24.935 s, PHPUnit reported 126.50 MB |
| Disposable MySQL privacy/analytics suite | 26 tests, 116 assertions passed on MySQL 8.4.13 |
| MySQL migration ordering | All pending migrations applied successfully to an empty disposable schema |
| Hybrid MySQL migration roundtrip | Down/up and repeated up preserved a synthetic historical row |
| MySQL backup/restore | `mysqldump`, drop/recreate of the disposable schema, import and original snapshot comparison passed; one synthetic user and two historical/hybrid entries preserved |
| Feature-flag disabling | Original stored records unchanged; existing flag/fallback regression suites retained |
| Linux frontend | Actual glibc Node 24.14.0; Vite build 10.30 s; all 58 JavaScript tests passed |
| Windows Laravel after security updates | 454 passed, 3 skipped; 4,126 assertions; 122.28 s |
| Self-contained registration test follow-up | 37 tests passed, 545 assertions; 6.60 s |
| Python after security updates | 204 run, OK, 1 skipped; 61.197 s |
| Current Windows model asset verification/inference | Both original assets verified; real offline model smoke passed |

Detailed evidence remains local in `.codex/phase6a-linux-php-complete.log`, `phase6a-linux-php-tests.log` (first section contains the successful MySQL suite), `phase6a-mysql-migration.log`, `phase6a-mysql-backup.log`, `phase6a-mysql-restore.json`, `phase6a-linux-node24-glibc.log`, `phase6a-windows-php.log`, `phase6a-registration-regression.log`, `phase6a-python-tests.log` and `phase6a-preflight.json`. These artifacts are excluded from version control and from release contents. Legacy Python discovery still emits its missing-root-script probe; unittest itself reports success, not live service verification.

The initial Linux full-suite attempt failed because GD lacked FreeType/fonts and because a registration test expected a pre-existing host SQLite fixture. The local PHP image recipe now installs GD JPEG/WebP/FreeType and DejaVu Sans. The registration test creates and removes its own unique synthetic file instead of relying on an existing database. The corrected full Linux suite passes. PHPUnit required a 512-MiB test-process memory limit; the initial 128-MiB run exhausted memory. This is a suite-level limit, not a measured production request minimum. Composer platform checks alone were insufficient to detect the graphics/font prerequisites.

The first Node installer ran on an Alpine base and still resolved the old Node 20 binary because the downloaded Node 24 binary needed glibc. Verification was repeated on Debian with the actual Node 24.14.0 binary and succeeded. Node engines and `.node-version` now document the required runtime. Existing large-chunk, dependency `use client`, and botanical URL build warnings remain; no UI redesign was performed.

### Dependency security and privacy

The initial Composer audit identified advisories in 12 packages. Compatible updates stayed within the existing major versions, including Laravel 12.53.0 to 12.74.0, Guzzle 7.10.0 to 7.17.0, PSR7 2.8.0 to 2.13.6, CommonMark 2.8.0 to 2.10.9 and Symfony 7.4 patch updates. The locked final audit reports no known advisories or abandoned packages. The JavaScript `follow-redirects` advisory was resolved through `npm audit fix` without force; the final audit reports zero findings. Python initially flagged certifi, NLTK and setuptools; updated versions are 2026.10.18, 3.10.4 and 84.1.0 respectively. The final audit of all 77 installed Python packages reports no known vulnerabilities; `pip check` passes. Exact audit JSON and update logs are under `.codex/phase6a-*`.

These are point-in-time advisory checks, not a claim that the system has no security defects. No unnecessary major framework/model upgrade was introduced. Original model weights, taxonomy, fusion, research data and professional annotation materials were not edited.

The `.env` file is ignored and not tracked; only `.env.example` is tracked. Known credential-pattern checks of this phase's files returned zero matches. Phase 6A artifacts (including tar files, binaries, synthetic state and the audit virtual environment) are now explicitly ignored. The local Gemini credential check returned absent without printing values; live Gemini validation is **pending**. No real student text was sent externally. Existing mocked provider/fallback tests do not substitute for live generation quality or latency.

### Resources and remaining acceptance gates

Fresh Windows actual-model regression: cold load/first inference 13,310.15 ms; warm mean 190.71 ms; four calls/two threads 627.48 ms; aggregate process CPU 5,890.63 ms; process RSS 960.59 MiB. These are **Windows**, not Linux or AWS measurements, and do not establish a speedup over Phase 5. Isolated MySQL idle container memory was observed at 582.6 MiB; its idle 1.08% Docker CPU snapshot is not a workload benchmark. The idle PHP container was sleeping, so its memory is not an application resource estimate. Docker's local memory allocation was about 7.60 GiB and 12 logical CPUs, not verified EC2 specifications.

The initial Linux ML dependency attempt failed on network delivery: pip timed out after 66.6 of 196.3 MB for the official PyTorch CPU wheel; another retry hit DNS resolution failure. A separate PyPI JSON-index response was truncated during dependency resolution. These original failures remain in `phase6a-linux-ml-https-build.log` and `phase6a-wheel-download.log`. The blocker was later resolved locally by downloading the official wheel in bounded byte ranges, verifying the complete 196,253,851-byte artifact and SHA-256, then installing it from the Docker build context. No ML model was replaced or retrained. See the final resolution section below; this supersedes the interim blocked status that was true when this report was first written.

The synthetic `local-e2e.py` fixture was subsequently executed against a working Linux ML service; actual results are recorded below. The staging/rollback procedure includes local fixture scope restrictions, GD/font and Node prerequisites, health/resource commands and a post-installation checklist. TLS/nginx/systemd/FPM execution on an actual target, independent research/professional validation, authorized live-provider checks and explicit deployment approval remain outstanding. No production readiness claim is made from these local results alone.

The execution policy rejected local file/container deletion, so cleanup is **partially complete**: the three active services (`magirem-phase6a-php-http`, `magirem-phase6a-ml`, `magirem-phase6a-mysql`) were stopped and no `magirem-phase6a` container remains running. Their containers/volumes are not removed; the stopped ML container retains only synthetic, randomly generated internal test credentials in Docker metadata until manually removed. No credentials were written to source or logs. The database volume holds only the isolated synthetic schemas `magirem_phase6a` and `magirem_phase6a_http`.

Exact local-only cleanup targets, if you want to reclaim disk space: stopped containers `magirem-phase6a-php-http`, `magirem-phase6a-ml`, `magirem-phase6a-php-complete`, `magirem-phase6a-php-final`, `magirem-phase6a-node24-glibc`, `magirem-phase6a-php-verified`, `magirem-phase6a-node24`, `magirem-phase6a-node`, `magirem-phase6a-php`, `magirem-phase6a-mysql`; volumes `magirem-phase6a-work`, `magirem-phase6a-state`, and `948f85002c5800c5eb9aa0894535eade9c601a7e2a32d6e3ef71a5054a65040f`; internal network `magirem-phase6a`. The inspected database schemas were only `magirem_phase6a` and `magirem_phase6a_http`, and the named work/state volumes were mounted only by these Phase 6A containers. Manual removal order: remove those exact containers, then those exact volumes, then the network. Do not use Docker prune.

At the prior cleanup attempt, policy rejected deletion of these in-workspace paths: `.codex/phase6a-audit-venv/`, `.codex/phase6a-linux-wheels/`, `.codex/phase6a-node24-bin`, `.codex/phase6a-source.tar`, `.codex/phase6a-vendor.tar`, and `.codex/phase6a-test-memory.sqlite` (read-only inspection showed one test-memory row). The wheelhouse path has since become the required 80-wheel verified offline cache and must be preserved. The other listed paths remain untouched; inspect before any manual cleanup, especially the SQLite file. All paths were resolved inside `C:\laragon\www\capstoneApp`. Preserve the checksum-verified Torch wheel, `.codex/phase6a-linux-requirements.lock`, `.codex/phase6a-*` evidence, and `.codex/phase6a-final-release/`. No original dataset, reviewer materials, application database or production user data was included in the release package.

### Release acceptance summary

| Criterion | Current status |
| --- | --- |
| Linux compatibility | Local Docker/WSL2 PHP, frontend, MySQL, ML dependencies and Flask passed; AWS Linux remains unverified |
| Actual hybrid inference | Both original Linux model assets loaded offline; English, Filipino and Taglish API flows passed; non-English GoEmotions is experimental, not accuracy-validated |
| Concurrent resource consumption | Local Linux two-worker/four-request smoke measured; target AWS capacity/stability remains pending |
| Offline model loading | Linux asset manifest and offline inference passed; no startup download occurred |
| MySQL backup/restore | Disposable synthetic rehearsal passed |
| Migration compatibility | Disposable MySQL and SQLite passed; target DDL locking still pending |
| Dependency audit | PHP/npm/77-package Windows Python audits clear; Linux `pip check` passed; Linux advisory audit and reviewed hash lock remain pending |
| Student privacy/access | Synthetic MySQL integration verified cross-user denial, no-consent exclusion and small-group suppression; not an exhaustive penetration test |
| Independent safety/referral | Existing automated suites passed; benign English/Filipino/Taglish smoke stayed non-escalated; professional validation still required |
| Provider/fallback | Missing-provider fallback worked end-to-end; provider not configured, so live Gemini remains pending |
| Dashboards/analytics | Admin Dashboard/Reports and Student Insights HTTP pages passed; 13 stored hybrid rows reached admin queries and were correctly suppressed below the 5-student threshold |
| Feature-flag rollback | Persistence preserved in disposable MySQL; existing flag-path regressions passed |
| Relevant regressions | Reported above, with skipped tests retained as skips; no claim of all platform checks passing |

Final disposition: **Phase 6A local Linux blocker resolved; not approved for production deployment**. Continue only with reviewed Linux dependency hashes/audit, institutional provider/privacy approval, and an authorized AWS staging acceptance. No AWS resource, production service, database, or deployed site was changed.

### Phase 6A changed files

`.gitignore`, `.node-version`, `composer.lock`, `package.json`, `package-lock.json`, `ml_service/requirements.txt`, `ml_service/deployment_preflight.py`, `tests/Feature/AccountVerificationFlowTest.php`, `deploy/hybrid/requirements-local-validated.txt`, `deploy/hybrid/requirements-linux.in`, `deploy/hybrid/Dockerfile.validation-php`, `deploy/hybrid/Dockerfile.validation-ml`, `deploy/hybrid/linux-model-smoke.py`, `deploy/hybrid/phpunit-mysql.xml`, `deploy/hybrid/mysql-rehearsal.php`, `deploy/hybrid/mysql-rehearsal.sh`, `deploy/hybrid/local-e2e.py`, `deploy/hybrid/README.md`, and this report. The local HTTP fixture is synthetic-only verification code, not a deployment framework or production endpoint.

### Phase 6A final blocker resolution and local Linux verification

#### PyTorch installation cause and verified fix

The failure was transport/resolver behavior, not a model or Python ABI incompatibility. Pip timed out after receiving 66.6 MB of the official 196,253,851-byte CPU wheel; a retry encountered DNS failure at `download-r2.pytorch.org`. Separately, a large PyPI PEP 691 JSON index response was truncated. The successful path fetched the official wheel in bounded HTTP byte ranges, joined the chunks, checked the exact byte length and the expected SHA-256, and installed that local file in its own Docker layer. Remaining exact-version dependencies resolved through a TLS PyPI mirror with bounded retries/timeouts. `pip check` returned “No broken requirements found.” No GPU/CUDA packages were added.

Wheel cache: `deploy/hybrid/torch-2.14.1+cpu-cp313-cp313-manylinux_2_28_x86_64.whl` (196,253,851 bytes; SHA-256 `331fa474e26e428e2e6af1143b2fdab19cee492d7d21897b8899ce1c14755662`). The wheel is excluded from Git. The exact wheel source, Docker build commands, and recovery notes are in `deploy/hybrid/README.md`. The resolved image package-version snapshot is `.codex/phase6a-linux-requirements.lock`; it is useful evidence, but is not a package-hash lock or a security approval.

#### Linux runtime and actual inference

| Item | Observed local result |
| --- | --- |
| Runtime | Python 3.13.5, Linux x86_64 / glibc 2.41 under WSL2 Docker; not EC2 |
| Key packages | Flask 3.1.3; PyTorch 2.14.1+cpu; Transformers 5.20.1; ONNX Runtime 1.32.0; NumPy 2.5.4; requests 2.34.2; psutil 7.2.2; Gunicorn 27.0.1 |
| Required model/tokenizer assets | Manifest verified, 460,828,487 bytes total; local-only/offline loading passed |
| Preflight cold import + model load + first hybrid inference | 16,169.28 ms |
| Preflight first combined API-equivalent inference | 7,311.37 ms (six-class 3,601.998 ms; GoEmotions 3,708.12 ms) |
| Preflight warm hybrid mean | 251.62 ms over five calls; observed six-class about 204–271 ms and GoEmotions about 25–34 ms |
| Two-thread/four-call preflight | 497.42 ms total; process CPU accumulated 976.86 ms; post-run RSS 921.52 MiB |
| Actual Gunicorn `/analyze` warm mean | 256.54 ms over four calls |
| Actual Gunicorn concurrency | Two concurrent request threads, four requests in 520.08 ms; container CPU delta 1,020,315 μs |
| Actual ML cgroup memory | 892,485,632 bytes current; 892,493,824 bytes peak during this smoke |
| First HTTP inference | 7,406.93 ms on the lazy GoEmotions first use after primary model loaded |

The measurements are small synthetic functional runs, not throughput guarantees, classifier accuracy, production SLA, or AWS performance. Startup timing includes model initialization and first inference; it is not a general container boot target. CPU time is accumulated process/cgroup work, not a CPU percentage.

The actual Flask/Gunicorn service loaded the original six-class DistilRoBERTa and the existing quantized GoEmotions ONNX model offline, then returned hybrid results for English, Filipino and Taglish samples. GoEmotions reported `english` compatibility for English and `experimental_non_english` for Filipino/Taglish. These smoke samples do not establish multilingual accuracy. The six-class predictions and hybrid fusion remain separate from scientific accuracy claims.

#### Laravel-to-Flask and dashboard journey

The full check used an internal-only Docker network, a fresh disposable MySQL schema `magirem_phase6a_http`, three synthetic accounts, and no production database or real student records. Laravel migrated the empty schema and ran the actual HTTP server against the actual Flask service. Three final chat turns—English, Filipino and Taglish—returned HTTP 200, completed sessions, GoEmotions `ok`, hybrid primary values, and the independent safety level `none`. Warm Laravel response times were 562.17, 541.77 and 559.73 ms (mean 554.55 ms). All responses explicitly reported `response_source=fallback`; Gemini was not configured, so this is not a live Gemini timing or quality test.

The final synthetic database held 13 chat entries across repeated integration runs; all 13 had GoEmotions status `ok` and persisted hybrid primary metadata. For these examples, `hybrid_emotion_source` remained `existing_classifier`; GoEmotions was additive and did not override the base primary. Admin Dashboard, Admin Reports and Student Insights returned 200 for the appropriate accounts. Cross-student session access and a student request to Admin Reports each returned 403. Admin aggregates counted 13 consented hybrid entries. They suppressed each emotion count because only one synthetic student consented, below the configured minimum of five. A temporary unconsented synthetic entry created inside a database transaction did not change dashboard or reports aggregates; the transaction was rolled back. This verifies the consent filter and small-group suppression with synthetic data, not an exhaustive access-control audit.

A separate missing-ONNX-path check returned GoEmotions `unavailable` with a sanitized `FileNotFoundError` type; fusion kept the original classifier's `happiness_joy` primary and did not apply an override. The active Gunicorn service remained healthy with both real models loaded. This tests optional-classifier failure behavior without unloading or altering either model.

#### Provider and remaining release gates

Health reported `provider_configured=false`; no authorized Gemini key was available in the isolated service, and the Laravel test environment explicitly had provider keys blank. The existing bounded fallback returned responses for all three synthetic language samples. Live Gemini availability, response latency, and conversational quality remain **pending**. No unauthorized external provider request was made.

Full PHP/MySQL/Node/Python regression results from the earlier Phase 6A section remain as recorded; they were not rerun because this resolution changed only the Docker ML installation/preflight/test harness. The new Linux-specific proof is the successful asset preflight, direct model smoke, Flask/Gunicorn API, Laravel HTTP conversation, persistence/consent/dashboard checks, and classifier-failure fallback above. Test output and benchmark evidence remain under `.codex/phase6a-*`; no raw synthetic text is included in the final metrics.

The Linux dependency lock and package advisory audit are now complete; the remaining gates are AWS-host and institutional checks, not local ML functionality. Verify the reviewed base-image digest and target PHP/GD/font/Node versions; run the prepared staging release on the actual authorized AWS host; measure full-host RAM/disk/CPU and concurrency with headroom; validate TLS/nginx/FPM/systemd/timeout/restart and isolated MySQL backup/restore behavior; obtain institutional approval for external AI processing; then perform a live-provider test with synthetic text only if approved. Keep new emotion flags off until staging review is approved. No deployment or AWS provisioning is authorized by this report.

Rollback remains non-destructive: turn `GOEMOTIONS_ENABLED`, `GOEMOTIONS_SHADOW_MODE` and `HYBRID_EMOTION_FUSION_ENABLED` off in both protected staging environments, refresh Laravel config, restart ML and queue workers, and verify the previous six-class/fallback path. Keep model assets, additive migration columns and all historical records. Use the previous reviewed code release and restore only from a previously verified staging backup; do not use `migrate:fresh`, blanket rollback, or record deletion.

### Final release preparation (local only)

- `deploy/hybrid/requirements-linux.in` pins the exact package versions from the verified Linux/Python 3.13 environment and upgrades the bundled installer from vulnerable pip 25.1.1 to pip 26.3. `deploy/hybrid/requirements-linux.lock` was generated with pip-tools 7.7.0 and hashes for all 79 lock entries, including the exact local Torch wheel hash. The lock file SHA-256 is `59baf14fad6ca48cf1286959fb70da94d2c8cbea4d4b439d335086bd388211b8`.
- The official CPU Torch wheel remains unchanged at 196,253,851 bytes, SHA-256 `331fa474e26e428e2e6af1143b2fdab19cee492d7d21897b8899ce1c14755662`. The remaining 79 package wheels were downloaded from official PyPI and checked against the generated hashes. A clean second download with `--index-url https://pypi.org/simple` matched all 80 cached wheel names and SHA-256 values byte-for-byte. The preserved wheelhouse contains 80 files and 403,526,260 bytes.
- Offline reproducibility passed in a fresh Linux/Python 3.13 virtual environment under Docker `--network none`, using `pip install --no-index --only-binary=:all: --require-hashes --find-links /wheelhouse -r requirements-linux.lock`. `pip check` returned `No broken requirements found`; pip reported version 26.3. The updated `Dockerfile.validation-ml` also built successfully as `magirem-phase6a-ml:release-local`, installed only the hash-locked dependencies, and passed `pip check`.
- `pip-audit 2.10.1` reported no known vulnerabilities through both PyPI and OSV services after the pip update. PyPI cannot match `torch==2.14.1+cpu` to a PyPI release, so its PyPI-service row is explicitly skipped; the OSV run reported no known vulnerabilities. The separately verified official wheel hash remains the integrity check for this CPU build. The release image also imported Flask, ONNX Runtime, CPU PyTorch and Transformers successfully with networking disabled (`torch.cuda.is_available() == false`).
- All 12 model/tokenizer files were rehashed and size-checked against `model_assets.json`: 460,828,487 bytes matched. No model, taxonomy, classifier or threshold was changed. The final local candidate payload is `.codex/phase6a-final-release/`, containing exactly 103 files: the 12 allow-listed model files, 80 verified wheels, the taxonomy registry, and 10 deployment/staging metadata files (including source and wheelhouse inventories). It is ignored by Git and is not a full Laravel source export.
- `deploy/hybrid/release-manifest.json` records the release identity, hashes, local validation, model/dependency inventory, measured WSL2 Linux resource results and unresolved gates. `deploy/hybrid/README.md` now has the reproducible lock/wheelhouse commands, offline installation, backup/restore and migration guidance, flags, service health checks, rollback steps and an AWS acceptance checklist.
- No disposable artifact was deleted: earlier deletion attempts were blocked. The exact existing cleanup candidates remain documented above; `.codex/phase6a-linux-wheels/` is now the required verified wheelhouse and must be preserved. The existing Linux model/runtime results remain WSL2 Docker measurements only, not AWS compatibility, capacity or performance claims.

Live Gemini verification remains pending because no authorized credential was available. The existing fallback remains configured; no external request was made. No production DB, AWS service, or deployed site was accessed or changed.

### Final exact-image verification and freeze (2026-11-26)

The exact local image `magirem-phase6a-ml:release-local` (`sha256:717d7bf603915cf3995955519f595ac43066754b90e9311f3e0d0392ceb132cc`) passed additional runtime tests with Docker networking disabled. The image ran the existing six-class DistilRoBERTa and INT8 GoEmotions ONNX model against the preserved local assets; all 12 file hashes matched `deploy/hybrid/model_assets.json` (460,828,487 bytes). Hybrid fusion executed; no weights, thresholds, or taxonomy logic were changed. The test initially found that the runtime package did not explicitly carry the taxonomy registry required by the GoEmotions wrapper. The verified registry was added to the local asset package at `config/emotion_taxonomy.json`; its SHA-256 is `0cfa97457f623144607486feb02691b89b1c0991a68bcc1d2c406c5375970d73`.

The Gunicorn service returned HTTP 200 from `/health` and `/analyze` for English, Filipino and Taglish synthetic expressions. Both classifiers loaded after warm-up; hybrid fusion was enabled in the isolated test. English GoEmotions compatibility reported `english`, while Filipino and Taglish were correctly labeled `experimental_non_english`. This confirms code execution only, not multilingual model quality. The API smoke measured first English inference at 4.66 s (including GoEmotions lazy load), later sample responses at 136–188 ms, four concurrent requests in 1.37 s, and an approximately 839 MiB cgroup memory peak. The standalone preflight measured 15.32 s for cold import/load/first inference, 156.32 ms warm hybrid mean, and 940 MiB process RSS. These are WSL2 Docker observations, not AWS measurements or capacity guarantees.

With Gemini unset and network disabled, an authenticated synthetic `/chat` call returned HTTP 200 and `response_source=fallback`; an unsigned request returned HTTP 401. The non-diagnostic output guard replaced a deliberately invalid synthetic output. No real credentials, student accounts, production database, provider requests, or persistent synthetic rows were used. Temporary chat/memory/replay state was in the disposable container's `/tmp`, and the container was removed after the test. Optional NLTK VADER data was absent in this image; its sentiment helper logged a handled resource warning while the existing semantic fallback completed. If VADER sentiment is required for staging parity, package and hash-verify that data offline before activation.

The release payload is intentionally an **asset/configuration package**, not a full source bundle: it contains the two model directories, 80 verified wheels, staging assets, and the taxonomy registry. The complete source remains an uncommitted working tree at branch `codex/goemotions-hybrid-local`, baseline `7e8bbe36fd13aef99a2d027b2f37efb778b03187`. No changes were staged, committed, pushed, merged, or deployed. `deploy/hybrid/source-release-inventory.json` records the SHA-256 and Git status of in-scope changed source/configuration/documentation files while excluding credentials, private records, datasets/reviewer responses, model binaries, caches, and disposable QA artifacts; use the recorded baseline plus these files to reconstruct and verify the source tree. It is not a substitute for the complete application source.

Security review was scoped to this local candidate. The example environment uses blank secret values, the container had no external network, source/models were read-only during API tests, and the tested route emitted no raw message text. Diagnostics do emit derived emotion labels/scores, risk level, message lengths and correlation IDs; use restricted/rotated logs and review institutional data-retention policy. A bounded process-memory idempotency cache retains response payloads for its configured TTL (default 900 seconds); it is not a persistent or shared HTTP cache, but it is a residual confidentiality consideration and must be explicitly accepted or changed before production authorization. No known lock-file advisories were reported by PyPI/OSV; this does not cover the local Torch build through PyPI, OS/base-image vulnerabilities, or future advisories. The staging template keeps the GoEmotions/fusion flags off by default.

Local acceptance of the two-model offline inference and fallback path is complete. The release is **not production-ready or deployed**: actual EC2 specifications and host headroom are unverified, target-specific OS/base-image and Laravel prerequisites require staging checks, an isolated database backup/restore and feature rollback must be rehearsed there, institutional approval/live Gemini credentials remain absent, and the idempotency-cache retention decision remains open. Keep local feature development frozen; only authorized staging preparation or release-blocker resolution should proceed.
