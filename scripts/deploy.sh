#!/usr/bin/env bash
# Deploy The Unique Island to Hostinger (or any SSH host) from your own computer.
#
#   export DEPLOY_HOST=1.2.3.4 DEPLOY_PORT=65002 DEPLOY_USER=u123456789
#   export DEPLOY_PATH=/home/u123456789/domains/theuniqueisland.com/laravel
#   # only for the "copy public/" layout (DEPLOY.md, option B):
#   export DEPLOY_PUBLIC=/home/u123456789/domains/theuniqueisland.com/public_html
#   # optional: a private key to log in with, and the folder of the server's PHP 8.5 command-line program
#   # (Hostinger's default `php` on SSH is older than the app needs): export DEPLOY_KEY=~/.ssh/key REMOTE_PHP_DIR=/opt/alt/php85/usr/bin
#   bash scripts/deploy.sh            # DRY_RUN=1 builds the package but does not connect
#
# What it does: builds the CSS/JS locally (the server has no Node), installs production-only PHP packages into a temporary copy of
# what is committed in git, packs it, uploads it, and on the server: maintenance mode -> replace code -> migrate -> rebuild caches
# -> restart queue -> flush page cache -> back online. It never touches .env, storage/ (photos, documents, backups) or logs.
set -euo pipefail

cd "$(dirname "$0")/.."
ROOT="$(pwd)"
: "${DEPLOY_PORT:=22}"
DRY_RUN="${DRY_RUN:-0}"
SKIP_TESTS="${SKIP_TESTS:-0}"
# Composer command. On Windows (Git Bash) composer is often a .bat file: set COMPOSER_CMD="php /c/path/to/composer.phar"
COMPOSER_CMD="${COMPOSER_CMD:-composer}"

say() { printf '\n\033[1m== %s\033[0m\n' "$*"; }
die() { printf '\033[31mERROR: %s\033[0m\n' "$*" >&2; exit 1; }

if [ "$DRY_RUN" != "1" ]; then
  for v in DEPLOY_HOST DEPLOY_USER DEPLOY_PATH; do [ -n "${!v:-}" ] || die "$v is not set (see the top of this file)"; done
fi
for tool in git php tar; do command -v "$tool" >/dev/null || die "$tool is required but not installed"; done
# shellcheck disable=SC2086
php -r 'exit(PHP_VERSION_ID >= 80500 ? 0 : 1);' || die "PHP 8.5 or newer is required on this computer (found $(php -r 'echo PHP_VERSION;')); the packages need it."
$COMPOSER_CMD --version >/dev/null 2>&1 || die "composer not found: set COMPOSER_CMD (see the top of this file)"
[ "$DRY_RUN" = "1" ] || command -v ssh >/dev/null || die "ssh is required"

if [ -n "$(git status --porcelain)" ]; then
  die "You have uncommitted changes. Commit them first: only committed files are deployed."
fi

if [ "$SKIP_TESTS" != "1" ]; then
  say "Running the tests (set SKIP_TESTS=1 to skip)"
  php artisan test --compact
fi


TMP="$(mktemp -d)"      # the code being packaged
OUT="$(mktemp -d)"      # where the archive is written (must be OUTSIDE $TMP, or tar reads its own output)
trap 'rm -rf "$TMP" "$OUT"' EXIT
say "Packaging the committed code into a temporary folder"
git archive HEAD | tar -x -C "$TMP"
rm -rf "$TMP/scrapers" "$TMP/prompts" "$TMP/tests" "$TMP/.claude" "$TMP/docs/openapi.json.bak" 2>/dev/null || true

KEY_OPTS=()
[ -n "${DEPLOY_KEY:-}" ] && KEY_OPTS=(-i "$DEPLOY_KEY" -o IdentitiesOnly=yes -o BatchMode=yes)
LOCK="$(sha256sum composer.lock | cut -d' ' -f1)"
SERVER_LOCK=""
if [ "$DRY_RUN" != "1" ] && [ "${FULL:-0}" != "1" ]; then
  SERVER_LOCK="$(ssh -p "$DEPLOY_PORT" "${KEY_OPTS[@]}" "$DEPLOY_USER@$DEPLOY_HOST" "cat '$DEPLOY_PATH/vendor/.lock-hash' 2>/dev/null" || true)"
fi
if [ "$SERVER_LOCK" = "$LOCK" ]; then
  say "PHP packages unchanged: the server keeps its own (FULL=1 to send them again)"
else
  say "Installing production PHP packages (no dev tools)"
  ( cd "$TMP" && $COMPOSER_CMD install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-progress )
  echo "$LOCK" > "$TMP/vendor/.lock-hash"
fi

ARCHIVE="$OUT/release.tar.gz"
tar -czf "$ARCHIVE" -C "$TMP" --exclude=.env --exclude='storage/logs' --exclude='storage/framework/cache' --exclude='storage/framework/sessions' --exclude='storage/framework/views' --exclude='database/*.sqlite' .
SIZE="$(du -h "$ARCHIVE" | cut -f1)"
say "Release package ready ($SIZE)"

if [ "$DRY_RUN" = "1" ]; then
  echo "DRY RUN: nothing was uploaded. The package contains:"
  tar -tzf "$ARCHIVE" | awk -F/ 'NF>=2 {print $2}' | sort -u | head -30 | sed 's/^/  /'
  cp "$ARCHIVE" "$ROOT/release-dry-run.tar.gz" && echo "A copy was saved as release-dry-run.tar.gz (delete it when done)."
  exit 0
fi

SSH=(ssh -p "$DEPLOY_PORT" "${KEY_OPTS[@]}" "$DEPLOY_USER@$DEPLOY_HOST")
REMOTE_TMP="/tmp/tui-release-$$.tar.gz"

say "Uploading"
scp -P "$DEPLOY_PORT" "${KEY_OPTS[@]}" "$ARCHIVE" "$DEPLOY_USER@$DEPLOY_HOST:$REMOTE_TMP"

say "Installing on the server"
"${SSH[@]}" bash -s -- "$DEPLOY_PATH" "$REMOTE_TMP" "${DEPLOY_PUBLIC:-}" "${REMOTE_PHP_DIR:-}" <<'REMOTE'
set -euo pipefail
APP="$1"; PKG="$2"; PUBLIC="$3"; PHPDIR="$4"
[ -n "$PHPDIR" ] && export PATH="$PHPDIR:$PATH"
cd "$APP"
[ -f .env ] || { echo "No .env in $APP. Do DEPLOY.md steps 6-7 first." >&2; exit 1; }
# A package without the PHP packages is only good on a server that already has them.
if ! tar -tzf "$PKG" | grep -c '^\./vendor/autoload.php$' >/dev/null; then
  [ -f vendor/autoload.php ] || { echo "No PHP packages on the server: deploy again with FULL=1." >&2; exit 1; }
  KEEP_VENDOR=1
fi
php artisan down --retry=30 || true
trap 'php artisan up || true' EXIT
# Replace code folders (keeps .env, storage/ and everything else the site created).
rm -rf app bootstrap/app.php bootstrap/providers.php config database/migrations database/seeders database/factories database/settings lang resources routes public/build
[ -n "${KEEP_VENDOR:-}" ] || rm -rf vendor
# the list of packages is rebuilt below from what is really there
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
tar -xzf "$PKG" -C "$APP"
rm -f "$PKG"
mkdir -p storage/app/public storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
# First deploy: the app key is created once and then never changed (changing it would log everyone out and break encrypted data).
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force
php artisan package:discover --ansi
php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize
php artisan queue:restart
php artisan app:flush-page-cache
# The sitemap is otherwise rebuilt only at night, so new pages would be missing from it until then.
php artisan sitemap:generate || echo "(sitemap not rebuilt, the nightly run will do it)"
if [ -n "$PUBLIC" ]; then
  cp -R public/build/. "$PUBLIC/build/" 2>/dev/null || { mkdir -p "$PUBLIC/build" && cp -R public/build/. "$PUBLIC/build/"; }
  cp public/.htaccess "$PUBLIC/.htaccess"
  cp public/robots.txt "$PUBLIC/robots.txt"
  echo "Copied public/build and .htaccess to $PUBLIC"
fi
php artisan app:preflight || echo "(preflight reported items to fix, see above)"
echo "Deployed."
REMOTE

say "Done. Open https://www.theuniqueisland.com and check the home page and /admin."
