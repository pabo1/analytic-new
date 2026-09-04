#!/bin/bash
# Ежедневный пайплайн: iiko:sync -> forecast (п.5.2, 5.3 ТЗ).
# Если iiko:sync упал (например, IIKO_DRIVER=null, реальные креды ещё не заданы) -
# forecast НЕ запускается, чтобы не считать по заведомо неактуальным остаткам.
set -euo pipefail
cd "$(dirname "$0")/.."

echo "[$(date -Is)] iiko:sync - старт"
docker compose exec -T app php artisan iiko:sync
echo "[$(date -Is)] iiko:sync - готово"

echo "[$(date -Is)] forecast - старт"
docker compose run --rm forecast
echo "[$(date -Is)] forecast - готово"
