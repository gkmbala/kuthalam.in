#!/usr/bin/env bash
# Kuthalam.in local WSL test helper.
# Usage:
#   bash scripts/test-local.sh          # php -l all files, then start server
#   bash scripts/test-local.sh lint     # only php -l check
set -e
cd "$(dirname "$0")/.."

echo "== PHP version =="
php -v | head -1

echo "== PHP syntax check (php -l) =="
find . \( -path ./.git -o -path ./vendor -o -path ./node_modules \) -prune -o -name '*.php' -print0 | xargs -0 -n1 php -l

echo "== Git ignore safety check =="
if [ -d .git ]; then
  git check-ignore -v config.php install.lock uploads/test-photo.jpg || true
  echo "Tracked files that must NEVER appear above: config.php, install.lock, uploads photos"
  git ls-files | grep -E '^(config\.php|install\.lock)$' && echo "ERROR: secret file is tracked!" && exit 1 || echo "OK: no secret files tracked."
else
  echo "No .git yet. Run: git init"
fi

if [ "${1:-}" = "lint" ]; then
  echo "Lint done."
  exit 0
fi

echo ""
echo "Starting local server: http://localhost:8080"
echo "Admin:    http://localhost:8080/admin"
echo "Install:  http://localhost:8080/install.php  (first time only)"
echo "Stop:     Ctrl+C"
php -S localhost:8080 router.php
