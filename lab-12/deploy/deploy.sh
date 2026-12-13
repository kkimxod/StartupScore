#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

echo "[1/6] Получение новой версии"
git pull --ff-only

echo "[2/6] Production-зависимости"
composer install --no-dev --optimize-autoloader --no-interaction

echo "[3/6] Миграции"
APP_ENV=prod APP_DEBUG=0 php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

echo "[4/6] Очистка кэша"
APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear

echo "[5/6] Прогрев кэша"
APP_ENV=prod APP_DEBUG=0 php bin/console cache:warmup

echo "[6/6] Проверка приложения"
curl -fsS http://127.0.0.1:8000/health
echo
echo "Деплой завершён успешно"
