#!/bin/bash
# HarbourEdge store - install or update on cPanel shared hosting (no SSH needed).
# Run from a cPanel cron job every minute while deploying; it does nothing once the current
# commit is deployed, so it is safe to leave in place. Output goes to ~/shop-deploy.log.
#
#   cd ~/shop && bash scripts/deploy-cpanel.sh >> ~/shop-deploy.log 2>&1
#
# The store is served at https://harboureg.com/shop through a link public_html/shop -> ~/shop/public.
# First run: creates .env for https://harboureg.com/shop and waits until DB_PASSWORD is filled in
# (cPanel > File Manager > shop/.env). Then installs. Later runs: pulls main, migrates, re-seeds settings.

set -u
cd "$(dirname "$0")/.." || exit 1
APP_DIR=$(pwd)

PHP=/opt/cpanel/ea-php83/root/usr/bin/php
[ -x "$PHP" ] || PHP=/opt/alt/php83/usr/bin/php
# The CLI default memory limit on shared hosting (128 MB) is too small for the API package.
PHP="$PHP -d memory_limit=1024M"
COMPOSER=$(command -v composer || true)
[ -n "$COMPOSER" ] || COMPOSER=/opt/cpanel/composer/bin/composer
if [ ! -f "$COMPOSER" ]; then
    COMPOSER="$(pwd)/storage/app/deploy/composer.phar"
    [ -f "$COMPOSER" ] || { mkdir -p storage/app/deploy && curl -sS -L -o "$COMPOSER" https://getcomposer.org/download/latest-stable/composer.phar; }
fi
export COMPOSER_HOME="$HOME/.composer"
export COMPOSER_ALLOW_SUPERUSER=0

mkdir -p storage/app
exec 9>storage/app/deploy.lock
flock -n 9 || exit 0

if [ -f storage/app/deploy-pull ]; then
    git pull --ff-only origin main && rm -f storage/app/deploy-pull
fi

HEAD=$(git rev-parse --short HEAD 2>/dev/null || cat REVISION 2>/dev/null || echo release)
[ -f "storage/app/deployed-$HEAD" ] && exit 0

echo
echo "=== $(date '+%F %T') deploying $HEAD in $APP_DIR"
$PHP -r 'echo "PHP ", PHP_VERSION, "\n";'
for ext in bcmath calendar ctype curl dom fileinfo gd intl mbstring openssl pdo_mysql tokenizer xml zip; do
    $PHP -m | grep -qi "^$ext$" || echo "MISSING PHP EXTENSION: $ext"
done

if [ ! -f .env ]; then
    echo "==> Creating .env"
    cat > .env <<'ENV'
APP_NAME=HarbourEdge
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://harboureg.com/shop
APP_TIMEZONE=Asia/Riyadh
APP_LOCALE=en
APP_CURRENCY=SAR

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=harboureg__store
DB_USERNAME=harboureg_store
DB_PASSWORD=
DB_PREFIX=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=sync
CACHE_STORE=file
FILESYSTEM_DISK=public

MAIL_MAILER=log
MAIL_FROM_ADDRESS=info@harbouredgesa.com
MAIL_FROM_NAME=HarbourEdge
ENV
    chmod 600 .env
fi

if [ ! -d vendor ] || [ composer.lock -nt vendor/autoload.php ]; then
    echo "==> Installing PHP packages (a few minutes)"
    $PHP "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress || { echo "ERROR: composer install failed"; exit 1; }
fi

grep -q '^APP_KEY=base64' .env || $PHP artisan key:generate --force

if grep -q '^DB_PASSWORD=$' .env; then
    echo "WAITING: put the database password in shop/.env (DB_PASSWORD=...) and this continues within a minute."
    exit 0
fi

if [ ! -f storage/installed ]; then
    echo "==> Installing the store"
    if [ -f storage/app/admin-login.txt ]; then
        ADMIN_PASSWORD=$(sed -n 's/^Password: //p' storage/app/admin-login.txt)
    else
        ADMIN_PASSWORD=$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 16)
        umask 077
        printf 'Admin URL: https://harboureg.com/shop/admin\nEmail: admin@harboureg.com\nPassword: %s\n' "$ADMIN_PASSWORD" > storage/app/admin-login.txt
        umask 022
    fi
    set -o pipefail
    $PHP artisan harbouredge:install --no-interaction --admin-email=admin@harboureg.com --admin-password="$ADMIN_PASSWORD" \
        | grep -v 'Admin password' || { echo "ERROR: install failed"; exit 1; }
    set +o pipefail
else
    echo "==> Updating the store"
    $PHP artisan migrate --force || { echo "ERROR: migrate failed"; exit 1; }
    for seeder in HarbourEdgePaymentSeeder HarbourEdgeShippingSeeder HarbourEdgeContentSeeder; do
        $PHP artisan db:seed --class="Database\\Seeders\\$seeder" --force || { echo "ERROR: $seeder failed"; exit 1; }
    done
fi

$PHP artisan harbouredge:app-key || { echo "ERROR: mobile app key failed"; exit 1; }

[ -L public/storage ] || $PHP artisan storage:link
[ -e public/vendor/api-platform ] || { mkdir -p public/vendor && ln -s ../../vendor/api-platform/laravel/public public/vendor/api-platform; }
[ -e "$HOME/public_html/shop" ] || ln -s "$APP_DIR/public" "$HOME/public_html/shop"
grep -q 'ea-php83' public/.htaccess || sed -i '1i # Run the store on PHP 8.3 (the main site keeps its own version)\n<IfModule mime_module>\n    AddHandler application/x-httpd-ea-php83 .php .php8 .phtml\n</IfModule>\n' public/.htaccess
$PHP artisan optimize:clear
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache
$PHP artisan responsecache:clear 2>/dev/null
$PHP artisan bagisto-api-platform:warm-cache >/dev/null 2>&1 || echo "WARNING: API cache warm-up failed (the API still works, first calls are slower)"

touch "storage/app/deployed-$HEAD"
echo "=== DONE $HEAD. Admin login is in shop/storage/app/admin-login.txt"
