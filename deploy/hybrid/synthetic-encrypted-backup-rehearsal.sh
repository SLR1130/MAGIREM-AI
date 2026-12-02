#!/usr/bin/env bash
set -euo pipefail

# Synthetic disposable container only. Never run this on a server or host DB.
[[ "${MAGIREM_REHEARSAL_ONLY:-}" == 'synthetic-container-only' ]]
[[ "${MYSQL_DATABASE:-}" == 'magirem_backup_rehearsal' ]]
[[ -n "${MYSQL_ROOT_PASSWORD:-}" && -n "${QA_BACKUP_PASSPHRASE:-}" ]]
[[ -f /.dockerenv ]]
export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
umask 077
ready=false
for attempt in $(seq 1 60); do
    if mysql --protocol=socket -uroot --batch --skip-column-names -e 'SELECT 1' >/dev/null 2>&1; then
        ready=true
        break
    fi
    sleep 1
done
[[ "$ready" == true ]]
export GNUPGHOME=/tmp/magirem-gpg
mkdir -m 700 "$GNUPGHOME"

mysql --protocol=socket -uroot magirem_backup_rehearsal <<'SQL'
CREATE TABLE synthetic_accounts (id INT PRIMARY KEY, label VARCHAR(80));
CREATE TABLE synthetic_entries (id INT PRIMARY KEY, account_id INT, text_value VARCHAR(100));
INSERT INTO synthetic_accounts VALUES (1, 'Synthetic account only');
INSERT INTO synthetic_entries VALUES (1, 1, 'Synthetic note only');
SQL

mysqldump --protocol=socket -uroot --single-transaction --routines --triggers --events --no-tablespaces --hex-blob magirem_backup_rehearsal \
    | gpg --batch --yes --pinentry-mode loopback --passphrase-fd 3 --symmetric --cipher-algo AES256 --output /tmp/synthetic-db.sql.gpg 3<<<"$QA_BACKUP_PASSPHRASE"
test "$(stat -c '%a' /tmp/synthetic-db.sql.gpg)" = 600
mysql --protocol=socket -uroot -e 'CREATE DATABASE magirem_backup_restore_check'
gpg --batch --yes --pinentry-mode loopback --passphrase-fd 3 --decrypt /tmp/synthetic-db.sql.gpg 3<<<"$QA_BACKUP_PASSPHRASE" 2>/dev/null \
    | mysql --protocol=socket -uroot magirem_backup_restore_check
count=$(mysql --protocol=socket -uroot --batch --skip-column-names magirem_backup_restore_check -e 'SELECT COUNT(*) FROM synthetic_entries e JOIN synthetic_accounts a ON a.id=e.account_id')
[[ "$count" == '1' ]]

mkdir -m 700 /tmp/synthetic-assets /tmp/synthetic-restore
mkdir -p /tmp/synthetic-assets/app/storage/app /tmp/synthetic-assets/units /tmp/synthetic-assets/nginx /tmp/synthetic-assets/tls
printf '%s\n' 'APP_KEY=synthetic-not-a-real-key' > /tmp/synthetic-assets/app/env-placeholder
printf '%s\n' 'synthetic-upload-only' > /tmp/synthetic-assets/app/storage/app/synthetic.txt
printf '%s\n' 'synthetic-previous-release' > /tmp/synthetic-assets/app/release-marker
printf '%s\n' 'synthetic-ml-service' > /tmp/synthetic-assets/units/ml.service
printf '%s\n' 'synthetic-nginx-configuration' > /tmp/synthetic-assets/nginx/site.conf
printf '%s\n' 'synthetic-certificate' > /tmp/synthetic-assets/tls/certificate-placeholder
tar -C /tmp/synthetic-assets -cf - . \
    | gpg --batch --yes --pinentry-mode loopback --passphrase-fd 3 --symmetric --cipher-algo AES256 --output /tmp/synthetic-assets.tar.gpg 3<<<"$QA_BACKUP_PASSPHRASE"
test "$(stat -c '%a' /tmp/synthetic-assets.tar.gpg)" = 600
gpg --batch --yes --pinentry-mode loopback --passphrase-fd 3 --decrypt /tmp/synthetic-assets.tar.gpg 3<<<"$QA_BACKUP_PASSPHRASE" 2>/dev/null \
    | tar -C /tmp/synthetic-restore -xf -
for item in app/env-placeholder app/storage/app/synthetic.txt app/release-marker units/ml.service nginx/site.conf tls/certificate-placeholder; do
    expected=$(sha256sum "/tmp/synthetic-assets/$item" | cut -d ' ' -f 1)
    restored=$(sha256sum "/tmp/synthetic-restore/$item" | cut -d ' ' -f 1)
    [[ "$expected" == "$restored" ]]
done
printf '%s\n' 'SYNTHETIC_ENCRYPTED_DATABASE_RESTORE_OK' 'SYNTHETIC_ENCRYPTED_ASSETS_RESTORE_OK' 'BACKUP_MODE_600_OK'
