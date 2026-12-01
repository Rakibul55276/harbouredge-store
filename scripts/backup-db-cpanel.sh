#!/bin/bash
# HarbourEdge store - daily database backup to a PRIVATE GitHub repository (run from a cPanel cron job).
#
#   bash ~/shop/scripts/backup-db-cpanel.sh >> ~/shop-backup.log 2>&1
#
# Needs ~/.harbouredge-backup-token (chmod 600): a GitHub fine-grained token that can only read and
# write the contents of the backup repository. Keeps a dated dump per day for 30 days plus latest.sql.gz.

set -u
APP_DIR="$HOME/shop"
REPO_URL="https://github.com/Rakibul55276/harbouredge-store-backups.git"
WORK="$HOME/shop-backups-repo"
TOKEN_FILE="$HOME/.harbouredge-backup-token"
KEEP_DAYS=30

echo "=== $(date '+%F %T') backup"

[ -f "$TOKEN_FILE" ] || { echo "ERROR: $TOKEN_FILE is missing"; exit 1; }
TOKEN=$(tr -d '\r\n ' < "$TOKEN_FILE")

env_value() { grep -E "^$1=" "$APP_DIR/.env" | head -1 | cut -d= -f2- | tr -d '\r' | sed -e 's/^"//' -e 's/"$//'; }
DB_HOST=$(env_value DB_HOST); DB_PORT=$(env_value DB_PORT); DB_NAME=$(env_value DB_DATABASE)
DB_USER=$(env_value DB_USERNAME); DB_PASS=$(env_value DB_PASSWORD)

MYCNF=$(mktemp)
chmod 600 "$MYCNF"
printf '[client]\nuser=%s\npassword=%s\nhost=%s\nport=%s\n' "$DB_USER" "$DB_PASS" "${DB_HOST:-localhost}" "${DB_PORT:-3306}" > "$MYCNF"
trap 'rm -f "$MYCNF"' EXIT

ASKPASS=$(mktemp)
chmod 700 "$ASKPASS"
printf '#!/bin/sh\necho "%s"\n' "$TOKEN" > "$ASKPASS"
trap 'rm -f "$MYCNF" "$ASKPASS"' EXIT
export GIT_ASKPASS="$ASKPASS" GIT_TERMINAL_PROMPT=0
GIT_URL="https://x-access-token@${REPO_URL#https://}"

if [ ! -d "$WORK/.git" ]; then
    git clone --depth 1 "$GIT_URL" "$WORK" || { echo "ERROR: cannot clone the backup repository"; exit 1; }
fi
cd "$WORK" || exit 1
git remote set-url origin "$GIT_URL"
git pull --ff-only --depth 1 -q origin HEAD 2>/dev/null || true
git config user.name "HarbourEdge backup"
git config user.email "backup@harboureg.com"

mkdir -p daily
DAY=$(date +%F)
mysqldump --defaults-extra-file="$MYCNF" --single-transaction --quick --routines --no-tablespaces --default-character-set=utf8mb4 "$DB_NAME" \
    | gzip -9 > "daily/$DAY.sql.gz.tmp"
if [ "${PIPESTATUS[0]}" -ne 0 ] || [ ! -s "daily/$DAY.sql.gz.tmp" ]; then
    rm -f "daily/$DAY.sql.gz.tmp"; echo "ERROR: mysqldump failed"; exit 1
fi
mv "daily/$DAY.sql.gz.tmp" "daily/$DAY.sql.gz"
cp "daily/$DAY.sql.gz" latest.sql.gz

find daily -name '*.sql.gz' -mtime +$KEEP_DAYS -print -delete

cat > README.md <<README
# HarbourEdge store database backups (PRIVATE)

Daily dumps of the store database \`$DB_NAME\` from harboureg.com/shop. Keep this repository private:
it contains customer and order data.

- \`latest.sql.gz\`: most recent backup
- \`daily/YYYY-MM-DD.sql.gz\`: one per day, last $KEEP_DAYS days

Restore into an EMPTY database: \`gunzip -c latest.sql.gz | mysql -u USER -p DATABASE\`

Last backup: $(date '+%F %T %Z'), $(du -h latest.sql.gz | cut -f1)
README

git add -A
git commit -qm "Backup $DAY" || { echo "Nothing changed"; exit 0; }
git push -q origin HEAD || { echo "ERROR: push failed"; exit 1; }
echo "=== done: daily/$DAY.sql.gz ($(du -h latest.sql.gz | cut -f1))"
