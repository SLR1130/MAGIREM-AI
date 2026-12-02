# Production update runbook: preparation only

Do not execute this runbook until the institution's authorized adult operator confirms credential rotation, demo-account authorization, independent safety/professional review, a maintenance window, and a verified recovery plan. It is a procedure to review, not evidence that production is ready. No production database was accessed during preparation.

## Release boundaries

- Preserve the existing application key, users, database, private uploads, `.env`, service configuration, DNS, and TLS. Never overwrite them with local or demo copies.
- Keep `MAGI_RESPONSE_PROVIDER=gemini` in the ML service. Do not copy or start Ollama/Gemma weights on production. The local source contains an optional Ollama route but production must explicitly select Gemini.
- Set `GOEMOTIONS_ENABLED=false`, `GOEMOTIONS_SHADOW_MODE=false`, and `HYBRID_EMOTION_FUSION_ENABLED=false` in the initial release. Keep internal HMAC auth enabled with a distinct, protected, non-exposed secret.
- The restricted pilot requires matching comma-separated positive synthetic user IDs in `MAGIREM_HYBRID_DEMO_USER_IDS` in both Laravel and ML configurations. Empty means no one is authorized. Assign only institutionally approved synthetic demo students with an `@example.test` address; the code also requires that reserved test domain, current AI consent, active approved student status, a signed subject-bound chat request, and both matching allowlists. Never use real student accounts for this pilot. Demo-account provisioning must be verified separately; institutional-address accounts cannot be used with this gate.
- Initial activation after backup and verification is only for the approved synthetic accounts. Analytics still requires its separate current consent, authorization and small-group suppression. No emotion prediction is a diagnosis or a scientifically validated result.

## Credential replacement

An authorized Google Cloud project owner must rotate the exposed OAuth client secret and Gemini API key. Create replacements with appropriate restrictions first; update the production secret store and service environment through the operator's approved mechanism, verify the OAuth login and a synthetic Gemini request, then revoke old credentials after continuity is confirmed. Do not paste keys into chat, shell commands, terminal recordings, Git, screenshots, reports or logs. If the existing Gemini key is restricted to the old server's IP or project, verify the replacement's restrictions, permitted API, quota and billing before use. Rotation and live Gemini verification remain pending.

## Backup and recovery gate

Use an operator-held GPG recipient public key, with its private key stored separately in approved access-controlled storage. Backups belong outside the web root in a root-owned `0700` directory, with `umask 077`, encrypted at rest and in transit, and retained according to the institution's policy. Verify recipient fingerprint through a separate trusted channel. Do not write plaintext SQL dumps or archives to disk. A DB operator must confirm the actual database name, local socket, least-privilege read account, free space, storage engines and application paths. `--single-transaction` protects only transactional tables; resolve any nontransactional-table consistency issue before continuing.

With the application in an authorized write-quiesced maintenance window, use an authorized backup-operator Bash session that can write to the restricted directory and access the recipient public key. After defining the verified `DB_NAME`, `BACKUP_DIR`, unique `BACKUP_ID`, `GPG_RECIPIENT` and `DB_CNF` as operator-local variables (never include passwords on the command line), the operator can use this pattern:

```bash
set -euo pipefail
umask 077
case "$DB_NAME" in ''|*[!A-Za-z0-9_]*) exit 1;; esac
case "$BACKUP_ID" in ''|*[!A-Za-z0-9_-]*) exit 1;; esac
test -d "$BACKUP_DIR" && test -r "$DB_CNF"
test ! -e "$BACKUP_DIR/$BACKUP_ID-database.sql.gpg"
test ! -e "$BACKUP_DIR/$BACKUP_ID-application-and-config.tar.gpg"
mysqldump --defaults-extra-file="$DB_CNF" --single-transaction --routines --triggers --events --no-tablespaces --hex-blob "$DB_NAME" \
  | gpg --batch --encrypt --recipient "$GPG_RECIPIENT" --output "$BACKUP_DIR/$BACKUP_ID-database.sql.gpg"
sha256sum "$BACKUP_DIR/$BACKUP_ID-database.sql.gpg"
```

Using a reviewed explicit path list, archive and encrypt in a separate stream: the current application release, its `.env` and application key, `storage/app` and actual upload paths, current ML unit and its protected environment file, nginx configuration, TLS certificate material and renewal configuration. Capture all symlink targets needed for restore, including Let's Encrypt `archive/` and `live/` if applicable. Resolve and verify exact paths and permissions on the actual host before building this list; the previous SSH observations are not a substitute. An archive pattern is:

```bash
sudo tar --acls --xattrs -C / -cpf - -T /secure/operator-reviewed-magi-paths.txt \
  | gpg --batch --encrypt --recipient "$GPG_RECIPIENT" --output "$BACKUP_DIR/$BACKUP_ID-application-and-config.tar.gpg"
sha256sum "$BACKUP_DIR/$BACKUP_ID-application-and-config.tar.gpg"
```

The list must contain explicit host-relative paths, be root-owned and reviewed for completeness; never print or publish archive contents or credentials. Verify both ciphertext files are mode `600` and owned by the backup operator. Decrypt and restore the SQL into a **separate operator-created, empty verification database** with an isolated account; verify record counts, constraints, selected synthetic-independent metadata, and upload/config restore without displaying private data. Verify the archive in an isolated directory with restricted permissions, including app key, file ownership, symlink targets, unit, nginx and certificates. Confirm the private key and a second authorized operator can recover the backup before touching production. Securely remove disposable *verification* copies according to institutional policy only after confirming their exact paths; do not erase the encrypted recovery copy.

Local-only rehearsal evidence: `synthetic-encrypted-backup-rehearsal.sh` streamed an encrypted synthetic MySQL dump, restored it into a separate synthetic schema, checked a relational row, encrypted a synthetic uploads/config archive, restored and compared synthetic placeholders for an app key, upload, previous release, ML unit, nginx and TLS, and checked mode `600`. It used a disposable `mysql:8.4` container with no network and tmpfs; no production data or production secret was accessed. It used a synthetic symmetric test passphrase, not the production public-key/recipient workflow. It does not verify actual production backup, private-key recovery, release switching, or completeness of host paths.

## Deployment and rollback order

1. Verify the exact complete source archive and model and wheelhouse inventories, excluding `.env`, student records, DB dumps, logs and Ollama weights. A release package is not a substitute for review of all uncommitted source changes. Confirm compiled frontend assets correspond to source.
2. Record current application release, environment, ML unit, database schema version, PHP/Python/runtime versions, nginx/TLS configuration, process health, available disk/RAM, and checksums without printing secrets or records. Verify the backup and isolated restore above.
3. Install the verified Python 3.13-compatible locked wheels offline in a separate virtual environment, not system Python. Install the 12 checked model files read-only. Reconstruct the reviewed Laravel/frontend source separately without overwriting `.env`, app key, uploads, or persistent storage. Verify ownership and permissions.
4. Review `php artisan migrate:status` and `php artisan migrate --pretend`. Apply only the approved additive GoEmotions metadata migrations after verifying the exact target. Do not run blanket `migrate`, `migrate:fresh`, seeders, or migration rollback against production without separate authorization; other pending migrations may modify existing records.
5. Switch the reviewed release during the approved window, retain the prior release, and restart only the necessary named units. Run synthetic tests for signed demo authorization, cross-user denial, independent safety, consent/suppression, both actual classifiers, and Gemini provenance. Do not infer live-provider success from health/configuration alone. Confirm memory/CPU/latency and existing-account functionality.
6. If checks fail, disable the three feature flags in both environments, clear/rebuild Laravel config, restart the affected service, and select the prior reviewed release while preserving the existing app key and state. Do not drop additive columns or overwrite the active database. Verify original behavior and preserve failed-state evidence. If recovery requires restoring data, restore the encrypted backup into a separate database, reconcile writes since backup, and switch only with operator approval.

After the database target and migration prerequisites are independently confirmed, the two individually scoped migration commands are:

```bash
php artisan migrate --path=database/migrations/2026_11_25_000000_add_goemotions_hybrid_metadata_to_emotional_entries.php --force
php artisan migrate --path=database/migrations/2026_11_27_000000_add_goemotions_language_metadata_to_emotional_entries.php --force
```

**Current status: local preparation only; production backup, rotation, release installation, demo activation and live Gemini verification remain pending.**
