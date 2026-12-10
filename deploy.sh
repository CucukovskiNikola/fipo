#!/usr/bin/env bash
# Deploy findemich.eu to Hostinger.
# Usage: ./deploy.sh
# Commit your changes first. This pushes main to GitHub, builds the frontend
# here, uploads it, then pulls and updates the server.
# SSH alias "findemich" lives in ~/.ssh/config (u771412037@92.113.19.135, port 65002).
#
# Why the frontend is built locally: Vite 8 (Rolldown) can't start its worker
# threads under Hostinger's shared-hosting process limits.
# Why composer runs with --no-scripts: proc_open is disabled on the server, so
# composer's script runner fails; we run package:discover via artisan instead.
set -euo pipefail

cd "$(dirname "$0")"

if [[ -n "$(git status --porcelain)" ]]; then
  echo "You have uncommitted changes. Commit them first." >&2
  exit 1
fi
if [[ "$(git branch --show-current)" != "main" ]]; then
  echo "Switch to main first (git checkout main)." >&2
  exit 1
fi

echo "==> Pushing main to GitHub"
git push origin main

echo "==> Building frontend locally"
npm ci --no-audit --no-fund
npm run build

echo "==> Updating code on server"
ssh findemich 'bash -s' <<'REMOTE'
set -euo pipefail
cd ~/domains/findemich.eu

OLD=$(git rev-parse HEAD)
# Drop old server-only edits (lockfile drift etc.); git is the source of truth.
git checkout -- vite.config.ts package-lock.json 2>/dev/null || true
git pull --ff-only origin main
NEW=$(git rev-parse HEAD)
[ "$OLD" = "$NEW" ] && echo "Code already up to date ($NEW)"

if [ "$OLD" != "$NEW" ] && git diff --name-only "$OLD" "$NEW" | grep -q '^composer.lock$'; then
  echo "==> composer install"
  composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
  php artisan package:discover --ansi
fi
REMOTE

echo "==> Uploading built assets"
rsync -az --delete -e ssh public/build/ findemich:domains/findemich.eu/public/build/

echo "==> Migrating and clearing caches"
ssh findemich 'cd ~/domains/findemich.eu && php artisan migrate --force && php artisan optimize:clear && git log --oneline -1'

echo "==> Done. Live: https://findemich.eu"
