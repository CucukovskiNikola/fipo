#!/usr/bin/env bash
# Deploy findemich.eu to Hostinger.
# Usage: ./deploy.sh
# Commit your changes first. This pushes main to GitHub, then pulls and builds on the server.
# SSH alias "findemich" lives in ~/.ssh/config (u771412037@92.113.19.135, port 65002).
set -euo pipefail

cd "$(dirname "$0")"

if [[ -n "$(git status --porcelain)" ]]; then
  echo "You have uncommitted changes. Commit them first." >&2
  exit 1
fi

echo "==> Pushing main to GitHub"
git push origin main

echo "==> Deploying on server"
ssh findemich 'bash -s' <<'REMOTE'
set -euo pipefail
export NVM_DIR="$HOME/.nvm"; [ -s "$NVM_DIR/nvm.sh" ] && . "$NVM_DIR/nvm.sh"
cd ~/domains/findemich.eu

OLD=$(git rev-parse HEAD)
# Drop old server-only edits (vite minify tweak, lockfile drift); git is the source of truth.
git checkout -- vite.config.ts package-lock.json 2>/dev/null || true
git pull --ff-only origin main
NEW=$(git rev-parse HEAD)

if [ "$OLD" = "$NEW" ]; then echo "Already up to date ($NEW)"; fi

if git diff --name-only "$OLD" "$NEW" | grep -q '^composer.lock$'; then
  echo "==> composer install"
  composer install --no-dev --optimize-autoloader --no-interaction
fi
if git diff --name-only "$OLD" "$NEW" | grep -qE '^package(-lock)?\.json$'; then
  echo "==> npm ci"
  npm ci --no-audit --no-fund
fi

echo "==> Building frontend"
npm run build

echo "==> Migrating and clearing caches"
php artisan migrate --force
php artisan optimize:clear

echo "==> Done: $(git log --oneline -1)"
REMOTE
