#!/bin/bash
# Prepares the NEMART backend after new code arrives on the server.
# Run by cPanel's "Deploy HEAD Commit" (see .cpanel.yml), or by a cron job when
# there is no terminal. Output goes to storage/logs/deploy.log.

set -uo pipefail

APP="$HOME/nemart.nemteksolutionsltd.com.ng"
LOG="$APP/storage/logs/deploy.log"
mkdir -p "$APP/storage/logs"
exec >>"$LOG" 2>&1

cd "$APP" || { echo "App folder $APP not found"; exit 1; }
echo
echo "=== Deploy started $(date '+%Y-%m-%d %H:%M:%S') at commit $(git rev-parse --short HEAD 2>/dev/null || echo unknown)"

fail() {
    echo "!!! Deploy FAILED: $1"
    # Never leave the site in maintenance mode after a failure.
    [ -n "${PHP:-}" ] && "$PHP" artisan up >/dev/null 2>&1
    exit 1
}

# --- Find PHP 8.2 or newer (the plain `php` command on shared hosts is often older).
PHP=""
for c in /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php \
         /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php \
         /usr/local/bin/php /usr/bin/php php; do
    if command -v "$c" >/dev/null 2>&1 && "$c" -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' >/dev/null 2>&1; then
        PHP="$c"
        break
    fi
done
[ -n "$PHP" ] || fail "no PHP 8.2+ found. In cPanel → MultiPHP Manager, set this domain to PHP 8.2 or newer."
echo "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

# --- Find Composer, or download it once into ~/bin.
COMPOSER=""
for c in /opt/cpanel/composer/bin/composer /usr/local/bin/composer /usr/bin/composer "$HOME/bin/composer.phar"; do
    if [ -f "$c" ]; then COMPOSER="$c"; break; fi
done
if [ -z "$COMPOSER" ]; then
    echo "Composer not found; downloading it to ~/bin/composer.phar"
    mkdir -p "$HOME/bin"
    curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o "$HOME/bin/composer.phar" \
        || fail "could not download Composer"
    COMPOSER="$HOME/bin/composer.phar"
fi

# --- Dependencies (vendor/ is not in git).
echo "--- composer install"
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress \
    || fail "composer install"

[ -f .env ] || fail ".env is missing. Upload it to $APP before deploying."

# --- Database and caches. Maintenance mode only around the migration.
"$PHP" artisan down --retry=15 || true
echo "--- migrate"
"$PHP" artisan migrate --force || fail "migrate"
"$PHP" artisan up

echo "--- caches"
"$PHP" artisan optimize:clear
"$PHP" artisan optimize || fail "optimize"

# Queue workers pick up the new code on their next job.
"$PHP" artisan queue:restart || true

[ -f public/build/manifest.json ] || echo "WARNING: public/build is missing. Run 'npm run build' on your computer and upload public/build."

echo "=== Deploy finished $(date '+%Y-%m-%d %H:%M:%S')"
