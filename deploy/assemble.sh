#!/usr/bin/env bash
# Builds the folder that is published to public_html.
# Usage: deploy/assemble.sh <empty output folder>
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
out="${1:?output folder required}"
mkdir -p "$out/laravel"
out="$(cd "$out" && pwd)"

cd "$root"
npm ci
npm run build

# Only committed backend files, so no local .env, logs or uploads can slip in.
git archive HEAD:backend | tar -x -C "$out/laravel"
rm -rf "$out/laravel/tests"
(cd "$out/laravel" && composer install --no-dev --optimize-autoloader --no-interaction --no-progress)

# Laravel's static files first, then the Angular build on top.
(cd "$out/laravel/public" && tar --exclude=./index.php --exclude=./.htaccess -cf - .) | tar -x -C "$out"
cp -R "$root/dist/tech/browser/." "$out/"
rm -f "$out/_redirects"
cp "$root/deploy/index.php" "$root/deploy/.htaccess" "$out/"

# Server-only files that a deployment must never overwrite.
printf '%s\n' '/laravel/.env' '/uploads/' > "$out/.gitignore"

# Which commit is live: https://mt.co.tz/version.txt
git rev-parse --short=7 HEAD > "$out/version.txt"

test -f "$out/index.html"
test -f "$out/index.csr.html"
test -f "$out/laravel/vendor/autoload.php"
