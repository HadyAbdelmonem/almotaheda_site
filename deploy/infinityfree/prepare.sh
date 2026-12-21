#!/usr/bin/env bash
# Build the upload tree for InfinityFree from a clean checkout of this repo.
#
#   ./deploy/infinityfree/prepare.sh /path/to/output
#
# Produces a folder you upload as-is into htdocs/ (see DEPLOY.md). Everything
# that needs a shell, Composer or Node is done here, because the host has none
# of them.

set -euo pipefail

OUT=${1:?usage: prepare.sh /path/to/output}
SRC=$(cd "$(dirname "$0")/../.." && pwd)
PHP_BIN=${PHP_BIN:-php}
COMPOSER_BIN=${COMPOSER_BIN:-composer}

echo "==> source: $SRC"
echo "==> output: $OUT"

rm -rf "$OUT"
mkdir -p "$OUT"

echo "==> copying tracked files"
git -C "$SRC" archive HEAD | tar -x -C "$OUT"

cd "$OUT"

echo "==> composer install --no-dev"
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --no-interaction --prefer-dist --no-scripts

# Tinker needs a shell to be useful, and on this host it only adds ~650 classes
# to the classmap - which is what pushes the autoloader over the 1 MB limit.
echo "==> removing laravel/tinker (no shell on the host)"
"$PHP_BIN" "$COMPOSER_BIN" remove laravel/tinker --no-interaction --update-no-dev

echo "==> composer dump-autoload (unoptimized: the host rejects PHP files >1 MB)"
# composer.json enables autoloader optimization; on this host the optimized
# classmap is a single PHP file over 1 MB and gets silently dropped on upload.
"$PHP_BIN" "$COMPOSER_BIN" config optimize-autoloader false
"$PHP_BIN" "$COMPOSER_BIN" dump-autoload --no-dev

echo "==> patching the autoloader for the 1 MB limit"
"$PHP_BIN" deploy/infinityfree/patch-autoloader.php "$OUT"

echo "==> building frontend assets"
if [ -f package-lock.json ]; then
  npm ci --no-audit --no-fund
else
  npm install --no-audit --no-fund
fi
npm run build
rm -rf node_modules

echo "==> clearing local caches"
rm -f bootstrap/cache/*.php
find storage/framework/views -type f ! -name '.gitignore' -delete 2>/dev/null || true
find storage/framework/cache/data -type f ! -name '.gitignore' -delete 2>/dev/null || true
find storage/framework/sessions -type f ! -name '.gitignore' -delete 2>/dev/null || true
find storage/logs -type f ! -name '.gitignore' -delete 2>/dev/null || true
rm -f database/database.sqlite

echo "==> adding host-specific files"
# install.php is deliberately NOT copied into public/ any more. It used to be
# re-created on every deploy, so the live site carried a one-time installer
# (table wipe, admin creation) long after setup was finished. Upload
# deploy/infinityfree/install.php to public/ by hand for the setup window and
# delete it right after (DEPLOY.md, step 6).
cp deploy/infinityfree/htdocs.htaccess "$OUT/.htaccess"
cp deploy/infinityfree/env.infinityfree "$OUT/.env.example"

echo "==> generating a production APP_KEY"
APP_KEY_VALUE=$("$PHP_BIN" artisan key:generate --show)
# Printed, never written into the upload tree: a key file sitting next to
# public/ is one FTP slip away from being uploaded (audit, 21 Dec 2026).

echo
echo "==> APP_KEY (paste this into .env on the server; it is not written to any file):"
echo "    APP_KEY=${APP_KEY_VALUE}"
echo
echo "==> result"
du -sh "$OUT"
echo "files: $(find "$OUT" -type f | wc -l)"
echo "largest PHP files:"
find "$OUT" -name '*.php' -printf '%s %p\n' | sort -rn | head -5 | awk '{printf "  %.0f KB  %s\n", $1/1024, $2}'
echo
echo "Next: read deploy/infinityfree/DEPLOY.md"
