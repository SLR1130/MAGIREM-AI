# MAGIREM Phase 6B AWS staging preparation

Date: 2026-11-27 (Asia/Manila)
Status: preparation only, not deployed

## Go/no-go

**Infrastructure staging: conditional GO after owner authorization and read-only verification.**

**Student-facing production release: NO-GO.** Independent human annotations, adjudication, ethics/privacy approval, multilingual review, and authorized provider review are still outstanding. This package does not change that decision.

## AWS access result

The local workstation has no AWS CLI and no verifiable AWS session. No AWS API call was made and no AWS resource was changed. The earlier console details supplied by the system owner are treated as unverified planning inputs only: an EC2 `t3a.large`, 2 vCPUs, 8 GiB RAM, Linux/UNIX, 35 GiB EBS root volume, and an Elastic IP. Confirm these values from the AWS console before staging.

The owner must provide or verify, without sharing credentials:

1. Region, availability zone, instance ID, architecture, AMI/OS release and kernel.
2. Actual free RAM, root/EBS free space, filesystem type, and swap.
3. PHP CLI/FPM version and extensions, Composer version, Node/npm versions, Python version, nginx version, and systemd availability.
4. MySQL version, character set/collation, database capacity, backup method, and a disposable staging database endpoint.
5. Whether the account permits a separate staging database and private loopback-only ML service.
6. Security group, TLS hostname, internal DNS, monitoring/alerting, and an authorized operator for rollback.

## Compatibility assessment

The verified local release requires approximately 938 MiB RSS for the ML process, 23.59 seconds cold model load plus first inference, and 163.26 ms warm hybrid inference in the rebuilt network-disabled container. These are local functional measurements, not AWS capacity claims.

| Area | Local release requirement | Staging decision |
|---|---|---|
| CPU/architecture | Linux x86_64; CPU-only PyTorch; both models loaded | `t3a.large` is compatible if the owner verifies x86_64 and usable CPU headroom |
| Memory | At least 2 GiB practical headroom after approximately 938 MiB ML RSS, PHP, MySQL and nginx | 8 GiB is likely workable for a single Gunicorn worker, but must be measured on the host |
| Storage | 12 model files, 460,828,487 bytes, locked wheelhouse, Laravel source, logs, backups | 35 GiB may fit the release, but verify free space and reserve backup/log capacity |
| Python | Python 3.13.5 target, hash-locked Linux dependencies, offline wheelhouse | Verify exact interpreter and glibc compatibility before install |
| Laravel | PHP extensions from `composer.lock`, Composer, Node build output, MySQL | Verify platform requirements and run a staging build only |
| ML service | Gunicorn, one worker and two threads as the reviewed starting point, loopback-only port 5018 | Do not increase workers until concurrency and memory are measured |
| Language behavior | English supported; Filipino and Taglish GoEmotions outputs experimental | Keep language metadata and safety safeguards enabled |

## Release asset verification

The current manifest is `deploy/hybrid/release-manifest.json`. The current release image is `magirem-phase6a-ml:release-local-20261127` with image ID `sha256:5e0d117495b4cf706eea765c12416576481e1bb3967ebf420fda9a6173e4f6a7`.

Local checks completed:

- 12/12 model and tokenizer hashes matched `deploy/hybrid/model_assets.json`.
- Model payload size: 460,828,487 bytes.
- Existing six-class DistilRoBERTa and INT8 ONNX GoEmotions assets are unchanged.
- 35-category registry and 28 native-label mapping are present.
- Linux dependency lock, verified wheelhouse inventory, staging environment template, Gunicorn unit, nginx template, frontend build, Laravel source, and both GoEmotions metadata migrations are present.
- `source-release-inventory.json` plus `source-release-inventory-2026-11-27-delta.json` account for the frozen source changes.
- Feature flags default to false: `GOEMOTIONS_ENABLED`, `GOEMOTIONS_SHADOW_MODE`, and `HYBRID_EMOTION_FUSION_ENABLED`.

## Isolated staging shape

Use an independent hostname and directory such as `/var/www/magirem-staging`. Use a disposable database and separate credentials. Keep the ML service on `127.0.0.1:5018`, protect Laravel to ML requests with a staging-only internal secret, and expose only HTTPS through nginx. Use synthetic accounts and synthetic messages only.

Required separation:

- Separate application directory, `.env`, `APP_KEY`, queue/cache state, uploads, logs and systemd unit.
- Separate MySQL database and backup location. Never point staging at the production database URL.
- Separate ML model mount, read-only to the service, with the same 12 verified assets.
- `APP_DEBUG=false`, secure cookies, restricted environment-file permissions, no Gemini key until approved.
- Monitoring for RAM, swap, disk, CPU, Gunicorn restarts, request latency, 5xx responses and model-loaded health flags.

## Authorized staging execution order

Run these only on the confirmed disposable staging host:

```sh
# 1. Reconstruct source from the recorded baseline plus both source inventories.
# 2. Verify every listed SHA-256 before installation.
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs
npm ci
npm run build
python3 -m venv .venv
.venv/bin/pip install --no-index --only-binary=:all: --require-hashes \
  --find-links /opt/magirem-release/wheelhouse \
  -r deploy/hybrid/requirements-linux.lock
.venv/bin/pip check

# 3. Confirm the target database is disposable before migration.
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate --force

# 4. Start the isolated ML unit and verify health.
systemctl start magirem-ml-staging
curl --fail http://127.0.0.1:5018/health

# 5. Run deployment preflight with the read-only model mounts.
.venv/bin/python ml_service/deployment_preflight.py \
  --primary-root /opt/magirem-models/primary \
  --go-root /opt/magirem-models/goemotions \
  --manifest deploy/hybrid/model_assets.json --require-service-config --smoke

# 6. Build a synthetic account and execute the acceptance suite below.
```

Do not execute these commands against production and do not put passwords in shell history.

## Staging acceptance tests

Record pass/fail evidence for each item:

1. Health reports both classifiers loaded after warm-up.
2. English, Filipino and Taglish synthetic messages return bounded responses and language metadata.
3. All 28 native labels remain available in the response contract and Admin Reports, including zero observations.
4. Hybrid output preserves base provenance, secondary cues, uncertainty and independent safety/referral decisions.
5. Authentication, role authorization, consent filtering, historical unknown-language handling and small-group suppression pass.
6. Admin Dashboard, Admin Reports and Student Insights render with the current source release.
7. One-worker/two-thread Gunicorn baseline is measured for cold startup, warm latency, four concurrent requests, CPU and RSS. Do not use local numbers as AWS claims.
8. A staging-only MySQL backup and restore preserves schema, counts, migrations and synthetic records.
9. Feature flags can be disabled and the legacy path remains usable without deleting metadata or historical rows.
10. Gemini testing is performed only with an authorized secret and synthetic text. Otherwise confirm the transparent fallback and record live-provider validation as pending.

## Backup and rollback

Before migration, create an encrypted staging backup using a protected login path. Verify restoration into a separate disposable database. For rollback, stop new traffic, set all three emotion flags to false, cache configuration, restart queue workers and the ML unit, then run health and synthetic legacy-path checks. Keep the additive columns, model assets, historical records and application key. Do not delete the migration or rewrite historical entries.

## Scientific separation

The 630-expression package remains a candidate dataset with zero independent human annotations. Infrastructure staging can use synthetic accounts, but it must not produce scientific accuracy, F1, calibration or psychological-validity claims. Any reviewed JSONL must keep validation and held-out test rows separate and provide independent native six-class and native GoEmotions labels before those scopes are scored.

## Remaining authorization gates

- Owner must authorize read-only AWS inspection or provide the infrastructure facts listed above.
- Infrastructure owner must authorize a disposable staging database, hostname, TLS and monitoring setup.
- Institutional/privacy approval is required before any real student data or external AI provider is used.
- Authorized Gemini credentials and provider approval are required for live-provider verification.
- No AWS resource provisioning, modification, production deployment, Git push or merge is included in this preparation.
