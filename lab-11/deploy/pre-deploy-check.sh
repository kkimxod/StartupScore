#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

echo "[1] composer validate"
composer validate --no-check-publish

echo "[2] tests"
SYMFONY_DEPRECATIONS_HELPER=disabled php vendor/bin/simple-phpunit

echo "[3] Doctrine schema"
APP_ENV=prod APP_DEBUG=0 php bin/console doctrine:schema:validate

echo "[4] YAML"
php bin/console lint:yaml config

echo "[5] Twig"
php bin/console lint:twig templates

echo "[6] APP_ENV=prod"
if ! grep -qE '^APP_ENV=prod' .env .env.local .env.prod 2>/dev/null; then
  echo "ОШИБКА: APP_ENV=prod не найден"
  exit 1
fi

echo "[7] APP_DEBUG не равен 1"
if grep -qE '^APP_DEBUG=1' .env.local .env.prod 2>/dev/null; then
  echo "ОШИБКА: APP_DEBUG=1 в production"
  exit 1
fi

echo "Все проверки пройдены"
