# Hybrid staging release procedure

Local preparation only. These templates have not been installed on AWS. Do not run legacy deployment scripts or point staging at a production database.

## Release contents and prerequisites

- Keep the current six-class DistilRoBERTa weights, INT8 ONNX GoEmotions model, fusion engine and 35-emotion registry unchanged.
- `model_assets.json` records SHA-256 and byte counts for every model and tokenizer file. All 12 source assets were rehashed against it for this release. The local payload is assembled at `.codex/phase6a-final-release/assets/{primary,goemotions}`; keep both directories read-only in staging. The payload is ignored by Git and must be transferred only through the institution's approved channel.
- The runtime also requires the canonical registry at `config/emotion_taxonomy.json`; GoEmotions loads its 28-label mapping from that file. The asset payload carries a verified copy at `.codex/phase6a-final-release/config/emotion_taxonomy.json` (SHA-256 `0cfa97457f623144607486feb02691b89b1c0991a68bcc1d2c406c5375970d73`). Deploy the registry from the reviewed source release at `/var/www/magirem-staging/config/emotion_taxonomy.json`; do not substitute the model-only `config.json` files.
- The payload is **models, tokenizer assets, the verified taxonomy copy, Python wheelhouse and staging files only**; it is not the complete Laravel/Python/frontend source. The exact baseline revision and file hashes for the dirty working tree are recorded in `source-release-inventory.json`. That inventory is not a source archive. Reconstruct or transfer the application source from the recorded baseline plus every listed in-scope file, and verify each inventory SHA-256 before testing. A plain `git archive` of the baseline would omit uncommitted source changes.
- `requirements-linux.in` records the exact Linux/Python 3.13 package pins observed in the successful Phase 6A run, plus the reviewed pip security update. `requirements-linux.lock` is the generated hash lock. The 80-wheel offline cache is at `.codex/phase6a-linux-wheels`; package wheels were downloaded from official PyPI with hash checking, while the local CPU PyTorch wheel was verified against its published source checksum. PyPI and OSV audits reported no known vulnerabilities after upgrading pip to 26.3; PyPI cannot identify the local `torch==2.14.1+cpu` build, so retain the separate OSV result and the wheel checksum as evidence. A clean venv installed the lock from the wheel cache with networking disabled and `pip check` passed.
- `wheelhouse-inventory.json` lists the exact 80 wheel filenames, byte sizes and SHA-256 values (403,526,260 bytes total); verify it against the transferred wheelhouse before offline installation. The inventory hash is recorded in `release-manifest.json`.
- Install PHP with the extensions required by `composer.lock`, matching FPM and CLI versions, Composer, Node/npm compatible with the project lockfile, MySQL, nginx and TLS certificates. Run `composer check-platform-reqs` on the target. Local PHP was 8.3.30; do not assume the old nginx PHP 8.5 socket exists.
- Community composition additionally requires GD with JPEG, WebP and FreeType support plus a readable compatible font (the existing Linux fallback is DejaVu Sans). Composer's platform check alone does not enforce these functional requirements. Node must satisfy `package.json` engines; `.node-version` records the validated Node 24.14.0 version. An Alpine image cannot run the glibc Node binary without a compatible runtime.
- Provision a dedicated staging database/user, application key, state directories and separate hostname. Reject any production hostname, database URL, credentials, or copied production records. Use synthetic accounts only.

## Prepare an isolated release

1. Reconstruct the source tree in `/var/www/magirem-staging` from the baseline revision and in-scope entries in `source-release-inventory.json`. Verify all inventory hashes before installation. Do not treat the ignored asset payload as the application source. Exclude `.env`, `.codex`, browser profiles, logs, private uploads, research reviewer responses, and live database/state files. Preserve research materials in the working repository; they are not web assets.
2. In that isolated release, run:

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader
   composer check-platform-reqs
   npm ci
   npm run build
   python3 -m venv .venv
   # Offline, hash-checked install from the prepared release wheelhouse.
   .venv/bin/pip install --no-index --only-binary=:all: --require-hashes \
     --find-links /opt/magirem-release/wheelhouse \
     -r deploy/hybrid/requirements-linux.lock
   .venv/bin/pip check
   ```

3. Populate protected Laravel and ML environment files using `staging.env.example` as a reference. It is a combined reference, not a ready-to-run secret file. Keep `APP_DEBUG=false`, HTTPS secure sessions, ML loopback URLs, offline Hugging Face flags, real random internal secrets of at least 32 characters, and new emotion flags OFF. Use distinct staging secrets. Generate `APP_KEY` only for the new isolated application, never regenerate an existing application's key. Keep `MAIL_MAILER=array`; leave Gemini credentials absent until approved. Verify the selected Gemini model against the authorized account before any live provider test.
4. Set dedicated `magirem-staging` ownership. Code and models are read-only to the service; only Laravel `storage`/`bootstrap/cache` and ML `/var/lib/magirem-staging` state are writable. Environment files must be accessible only to the intended service identity (0600 or carefully scoped 0640). No world-writable permissions. Create state directories before starting systemd.
5. With the ML environment loaded securely, verify assets:

   ```sh
   .venv/bin/python ml_service/deployment_preflight.py \
     --primary-root /opt/magirem-models/primary \
     --go-root /opt/magirem-models/goemotions \
     --manifest deploy/hybrid/model_assets.json --require-service-config
   ```

   Never regenerate the manifest to make a mismatch disappear. `--record-assets` is a release-authoring operation, not deployment verification. On isolated staging, add `--smoke --output /protected/path/preflight.json` for actual load/inference/concurrency checks. Smoke temporarily enables hybrid classification inside that CLI process only and uses a synthetic expression.

### Gemini configuration readiness

The template intentionally leaves `GEMINI_API_KEY` and `GEMINI_MODEL` blank. The existing ML service reads them from the protected systemd `EnvironmentFile`; do not commit them, put them in command history, or print them in logs. Only after institutional approval and an authorized credential handoff, install the key through the approved secret-management process with file access restricted to the service operator, restart the ML service, confirm its health configuration without logging the key, then test with synthetic text. Without that approval and credential, keep both variables unset and use the existing fallback. Live Gemini verification is pending.

### Reproduce the locked Python environment

The lock targets the verified Linux x86_64/Python 3.13 environment. `pip-tools` is a release-maintainer tool, not a production dependency. Generate or refresh the lock only after repeating model/API checks, from the pinned `.in` file and the wheelhouse containing the verified CPU Torch artifact:

```sh
python3 -m venv /tmp/magirem-lock-tools
/tmp/magirem-lock-tools/bin/pip install --index-url https://pypi.org/simple 'pip==26.3' 'pip-tools==7.7.0'
/tmp/magirem-lock-tools/bin/pip-compile --generate-hashes --allow-unsafe --no-header --no-annotate \
  --strip-extras --no-emit-find-links --resolver=backtracking --find-links /path/to/wheelhouse \
  deploy/hybrid/requirements-linux.in -o deploy/hybrid/requirements-linux.lock
/tmp/magirem-lock-tools/bin/pip download --only-binary=:all: --require-hashes \
  --find-links /path/to/wheelhouse --dest /path/to/wheelhouse \
  -r deploy/hybrid/requirements-linux.lock
```

Keep the wheelhouse beside the release payload at `/opt/magirem-release/wheelhouse`. The install command above is intentionally `--no-index`; the network-disabled Linux rehearsal proved that the pinned artifacts are sufficient. Never replace the verified Torch wheel with an unpinned index lookup.

## Database ordering, backup and restoration

1. Confirm the connected database is the disposable staging database before any migration. Record `php artisan migrate:status`; review `php artisan migrate --pretend` and all pending changes. Earlier migrations may be prerequisites; do not assume only one migration is pending or run migrations blindly.
2. Back up the staging database before upgrading. Use a protected MySQL login path/configuration, not a password in a command or report. An operator-run example is:

   ```sh
   mysqldump --login-path=staging --single-transaction --routines --triggers --events --no-tablespaces magirem_staging > /protected/backups/staging-before.sql
   sha256sum /protected/backups/staging-before.sql
   mysql --login-path=restore magirem_restore < /protected/backups/staging-before.sql
   ```

   Provision the separate restore database first. Restrict/encrypt backup storage, keep it outside `public`, and verify restored schema, counts and representative synthetic records. Transactional backups require transactional tables; quiesce writes and queue workers for a coordinated application/state backup. For SQLite ML state, use SQLite backup facilities or stop writers before copying files; do not copy a live SQLite file without its WAL state. Retain the matching application key and release identifier securely.
3. Only after a successful restore rehearsal, apply reviewed migrations with `php artisan migrate --force` to **staging**. Hybrid migration `2026_11_25_000000` is additive and indexed, preserving historical text/response rows. Test MySQL DDL locking/time on the target before production approval; SQLite checks do not establish MySQL compatibility.
4. Cache the reviewed Laravel configuration with `php artisan config:cache`. Restart queue workers after configuration changes using the project's existing queue supervision. Keep mail delivery disabled for synthetic testing.

## Services and verification

- Review/install `magirem-ml-staging.service` only on the isolated Linux host. Run `systemd-analyze verify` first. One Gunicorn worker bounds model replication; two threads are a staging starting point, not a certified capacity setting. Do not enable Flask debug or a development server publicly.
- Model assets are checked by `ExecStartPre`; actual model initialization remains lazy. `/health` reports configured versus loaded state. An unloaded model before the first inference is not itself a failure. Asset verification does not replace an authorized synthetic warm-up.
- Review domain, certificates, root directory, timeouts and actual FPM socket in `nginx-staging.conf.example`; run `nginx -t` before reload. It intentionally does not expose ML. Keep port 5018 loopback-only and closed in security groups. Never copy the legacy root nginx configuration blindly.
- From the host, `curl --fail http://127.0.0.1:5018/health` verifies availability without student content. Check model-loaded booleans after a synthetic authenticated application request. A configured provider is **not** a verified healthy provider. Do not make provider probes with student records.
- Authorized operators may inspect `systemctl status magirem-ml-staging`, `systemctl show magirem-ml-staging -p MemoryCurrent -p CPUUsageNSec` and restricted `journalctl -u magirem-ml-staging`. Set retention and rotation. Do not export logs to a public dashboard.
- Use existing request metrics/provenance to count errors and fallback frequency and measure API latency. Validate database connectivity through a protected CLI/staging smoke test, not a publicly exposed database diagnostic. Alert on service restart loops, persistent inference failures, fallback increases and latency relative to a measured staging baseline. No new monitoring backend is required.
- Provider HTTP retries/timeouts are bounded by existing code. Application/request timeouts are not hard cancellation of a running native ONNX call; test stalled-request recovery and resource limits on Linux. Gunicorn threaded-worker timeout is not a guaranteed per-request deadline.
- Run student chat, history, insights, admin aggregate reports, consent refusal, cross-user denial, counselor and appointment regressions on synthetic data. Recheck suppression and historical records. Enable shadow/fusion flags only after staging review; restart ML and refresh Laravel config coherently. Remove only the synthetic fixtures you created.

## Safe rollback

1. Disable `GOEMOTIONS_ENABLED`, `GOEMOTIONS_SHADOW_MODE`, and `HYBRID_EMOTION_FUSION_ENABLED` in both applicable environments; refresh Laravel configuration and restart ML/queue workers. Verify original-model/fallback behavior. Keep additive metadata columns and historical rows.
2. If needed, select the previous reviewed application release with its matching configuration and unchanged application key. Retain model assets and backups. Do not run `migrate:fresh`, seeders, blanket `migrate:rollback`, or delete emotional records on a populated system.
3. Whole-history schema rollback is not approved: an older users/Google-ID index down-migration failed in a disposable SQLite check. The hybrid migration's own down/up roundtrip was fixed and tested, but destructive schema rollback is not the normal release reversal.
4. If restoration is necessary, quiesce writers, preserve the failed state for authorized investigation, restore the verified backup into a separate database, validate it, and switch only after explicit operator approval. Reconcile post-backup writes instead of silently losing them.

For the feature rollback, edit the protected files locally and set all three flags to `false`; do not put secret values in a shell command or ticket. Then:

```sh
sudoedit /var/www/magirem-staging/.env
sudoedit /etc/magirem-staging/ml.env
cd /var/www/magirem-staging
php artisan config:clear
php artisan config:cache
php artisan queue:restart
sudo systemctl restart magirem-ml-staging
sudo systemctl is-active magirem-ml-staging
curl --fail http://127.0.0.1:5018/health
```

Verify the original six-class/fallback path and the historical records before considering rollback complete. Do not down-migrate the additive fields or restore over the active database as part of this feature-flag rollback.

See `docs/PHASE5_PRODUCTION_READINESS.md` for actual measurements, test evidence and unresolved gates. This package does not authorize production deployment.

## Local Phase 6A rehearsal assets

`Dockerfile.validation-php` and `Dockerfile.validation-ml` are **local validation recipes**, not production images. They use an already available local PHP base image and must not be pushed or treated as portable, audited release images. The Linux package set is now hash-locked and audited; a future staging image still requires a reviewed base-image digest and target-host acceptance. Build PHP first; the ML recipe references that local image. Never send the repository root (including secrets) as a Docker build context; use only `deploy/hybrid` as the context.

#### Local Linux CPU-wheel recovery and validation (2026-11-26)

The original pip download from `download-r2.pytorch.org` timed out after 66.6 MB of a 196,253,851-byte wheel; a retry then failed DNS resolution. A separate PyPI JSON-index response used by dependency resolution was truncated. The successful local recovery fetched the official CPU wheel in bounded byte ranges, reassembled it, verified its exact length and SHA-256, then let Docker verify the same checksum before installation. The original model architecture and weights were not altered.

- Wheel: `torch-2.14.1+cpu-cp313-cp313-manylinux_2_28_x86_64.whl` from the [official PyTorch CPU wheel host](https://download-r2.pytorch.org/whl/cpu/torch-2.14.1%2Bcpu-cp313-cp313-manylinux_2_28_x86_64.whl).
- Expected SHA-256: `331fa474e26e428e2e6af1143b2fdab19cee492d7d21897b8899ce1c14755662`.
- Place the checksum-verified wheel beside `Dockerfile.validation-ml`; `.gitignore` excludes it from commits. The Dockerfile verifies this wheel, then installs `requirements-linux.lock` with `--require-hashes` and bounded retries/timeouts. The remaining Python wheels are available in the preserved local wheelhouse; PyPI and OSV returned no known advisories for the final lock. Keep package sources and versions under review.
- Rebuild the local validation images from this directory only:

  ```sh
  cd deploy/hybrid
  docker build -f Dockerfile.validation-php -t magirem-phase6a-php:local .
  docker build -f Dockerfile.validation-ml -t magirem-phase6a-ml:release-local .
  ```

The initial ML image's `pip check` passed and recorded its versions at `/opt/requirements-linux.lock`; the captured snapshot remains `.codex/phase6a-linux-requirements.lock`. The generated release lock was then installed into a fresh Python 3.13 venv with Docker networking disabled, verified by `pip check`, and audited using both PyPI and OSV. The preserved wheelhouse contains 80 wheels (403,526,260 bytes). This Docker Linux runtime is WSL2, not EC2. Actual asset, offline-load, hybrid, Gunicorn endpoint, Laravel integration, consent and authorization results are in `docs/PHASE5_PRODUCTION_READINESS.md`. The standalone `linux-model-smoke.py` uses only synthetic text and reports timing/resource values without returning the text. Do not use these figures as accuracy, clinical or AWS results.

## AWS staging acceptance checklist (not executed)

No AWS resources were inspected, provisioned or changed for this preparation. Before an authorized staging run, the operator must:

- Confirm the live EC2 instance ID, type, state, region, architecture, OS image, attached EBS volumes, free storage and available RAM in the AWS console. Earlier chat mentioned `i-022977d26aae8506f` and `t3a.large`; that is historical context, not a current verified specification.
- Measure host RAM, disk, CPU and startup headroom on the actual target. Local WSL2 ML peak was about 892 MiB cgroup memory (post-run RSS about 922 MiB) and cold model startup plus first hybrid inference was about 16.2 seconds. These are not AWS capacity or performance results; budget additional memory for PHP, MySQL, queues and the operating system.
- Verify Python 3.13, x86_64/glibc compatibility for the pinned wheels, `libgomp1`, PHP/Composer requirements, GD with JPEG/WebP/FreeType, the configured font, Node version and Composer/npm platform checks.
- Transfer and checksum the exact read-only model payload, install from the hash-verified wheelhouse, set offline model flags, and run deployment preflight plus an actual `/health` and synthetic `/analyze` smoke.
- Use the supplied one-Gunicorn-worker/two-thread service as the starting point; test cold start, repeated inference, concurrent requests, restart behavior, OOM/headroom, request timeouts and error recovery before considering any worker increase.
- Use a separate staging hostname and isolated database with a verified backup/restore rehearsal. Keep port 5018 loopback-only or otherwise private, require internal API authentication, configure HTTPS, secure cookies, restrictive environment-file permissions and log rotation.
- Keep emotion/fusion flags off until approved. If Gemini is authorized, verify its staging credential securely and test with synthetic text only; otherwise confirm the existing fallback and leave live-provider status pending.
- Re-run synthetic student/admin authorization, consent, privacy-suppression, safety/referral, historical-record and rollback checks; monitor memory, CPU, latency, errors and fallback rate during the run.

## Final local release-image verification (2026-11-26)

The exact `magirem-phase6a-ml:release-local` image (`sha256:717d7bf603915cf3995955519f595ac43066754b90e9311f3e0d0392ceb132cc`) was tested with Docker networking disabled, read-only source/model mounts, and temporary writable state only. Both models loaded from the verified local assets. The standalone preflight matched all 12 model files (460,828,487 bytes) and performed actual DistilRoBERTa, INT8 ONNX and fusion inference. The Gunicorn `/analyze` endpoint returned successful fused results for English, Filipino and Taglish; non-English GoEmotions signals are experimental, not validated language performance. A signed synthetic `/chat` request returned HTTP 200 with `response_source=fallback` while Gemini was unset; unsigned chat returned HTTP 401. The non-diagnostic output guard replaced a deliberately invalid synthetic output. No external provider call was made.

Observed WSL2-only figures: preflight cold import/load/first inference 15.32 s, its warm hybrid mean 156.32 ms and process RSS 940 MiB; Gunicorn first English request including GoEmotions lazy load 4.66 s, subsequent warm mixed-language requests 136–188 ms, four concurrent requests in 1.37 s, and cgroup memory peak about 839 MiB. These are test-run measurements, not accuracy, AWS, or capacity claims. A missing optional NLTK VADER lexicon produced a handled warning during the chat smoke; the existing semantic fallback completed. If VADER sentiment is required for staging parity, package and verify that resource offline before activation.

Reproduce the model/API smoke from the reviewed source root by mounting that root at `/work`, the two model directories read-only at `/opt/magirem-models/{primary,goemotions}`, setting the offline and model environment shown in `staging.env.example`, and running:

```sh
docker run --rm --network none --read-only \
  --tmpfs /tmp:rw,nosuid,nodev,size=96m \
  -e HOME=/tmp -e PYTHONPATH=/work/ml_service \
  -v "$PWD/ml_service:/work/ml_service:ro" \
  -v "$PWD/config:/work/config:ro" \
  -v "$PWD/deploy/hybrid:/work/deploy/hybrid:ro" \
  -v /opt/magirem-models/primary:/opt/magirem-models/primary:ro \
  -v /opt/magirem-models/goemotions:/opt/magirem-models/goemotions:ro \
  magirem-phase6a-ml:release-local \
  python /work/ml_service/deployment_preflight.py \
    --primary-root /opt/magirem-models/primary \
    --go-root /opt/magirem-models/goemotions \
    --manifest /work/deploy/hybrid/model_assets.json --smoke
```

For the Gunicorn multilingual check, use the same restricted mounts with a separately created test-only environment containing random ephemeral internal-auth secrets and `/tmp` memory/replay paths; do not mount the repository root or its `.env`. Start with `gunicorn --bind 127.0.0.1:5018 --workers 1 --threads 2 --worker-tmp-dir /tmp phase4a_secure_api:app`, then run `/work/deploy/hybrid/linux-model-smoke.py` inside that same isolated container. Never reuse production secrets.

`mysql-rehearsal.php`, `mysql-rehearsal.sh` and `phpunit-mysql.xml` are restricted to an isolated Docker network and the disposable schemas `magirem_phase6a` and `magirem_phase6a_http` on `magirem-phase6a-mysql`. Their accounts/data are synthetic and grants no production access. Do not publish database ports. The shell fixture **drops and restores `magirem_phase6a` only**; never run it on an existing server. The PHP fixture refuses other configured databases/hosts. Preserve the pre-test synthetic snapshot until restore verification finishes; selected PHPUnit tests may then reset disposable test tables.

After a reviewed staging installation, run and record these acceptance checks (not executed against production here):

```sh
composer check-platform-reqs
php artisan migrate:status
nginx -t
systemctl is-active magirem-ml-staging
curl --fail http://127.0.0.1:5018/health
systemctl show magirem-ml-staging -p MemoryCurrent -p CPUUsageNSec
```

Then use synthetic application accounts to verify chat, history, insights, consent withdrawal, admin aggregates, counselor scope, appointments and cross-account denial. Check model-loaded flags after authenticated warm-up, source provenance without text logging, bounded timeout/fallback recovery, HTTPS secure cookies, and persisted historical counts. Record a verified restore and flag rollback before enabling any new feature.

For non-destructive rollback, set all three emotion feature flags OFF in both protected environment files, then run `php artisan config:cache`, `php artisan queue:restart` and `systemctl restart magirem-ml-staging` on the authorized staging host. Keep the application key, metadata columns, historical data and model assets. Re-run the health and synthetic legacy-path checks. These commands do not authorize a production change.
