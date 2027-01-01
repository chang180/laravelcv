#!/bin/bash
# Paste into Claude Code on the web → Environment → Setup script
# See: https://code.claude.com/docs/en/claude-code-on-the-web#setup-scripts
set -euo pipefail

cd "${CLAUDE_PROJECT_DIR:-.}"

COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --prefer-dist

if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --no-interaction
  php artisan passport:keys --no-interaction || true
fi

if ! command -v mariadbd >/dev/null; then
  apt-get update && apt-get install -y mariadb-server
fi

service mariadb start
mariadb -e "CREATE DATABASE IF NOT EXISTS laravelcv; CREATE DATABASE IF NOT EXISTS laravelcv_testing; ALTER USER 'root'@'localhost' IDENTIFIED BY '';"

php artisan migrate --no-interaction --force

npm install
npm run build
