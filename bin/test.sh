#!/bin/bash
# Безопасный запуск тестов внутри контейнера app.
#
# Почему не просто `docker exec analytic-new-app-1 php artisan test`: контейнер
# получает боевой DB_CONNECTION=pgsql через docker-compose (env_file: .env) -
# это настоящая переменная окружения процесса ($_SERVER), а не .env-файл.
# force="true" в phpunit.xml тут не спасает: PHPUnit им правит только
# putenv()/$_ENV, но не $_SERVER, откуда Laravel эту переменную и читает.
# Однажды это уже привело к сносу боевых демо-данных через RefreshDatabase.
#
# Единственный надёжный способ - явно переопределить БД для конкретного
# docker exec (тесты и так используют sqlite :memory:, см. phpunit.xml).
set -euo pipefail
cd "$(dirname "$0")/.."

# tests/ и .env(.testing) намеренно не в образе (.dockerignore) - копируем на
# время прогона, они нужны только phpunit'у, не приложению в проде.
docker cp tests analytic-new-app-1:/var/www/html/tests

docker exec \
  -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: \
  -e DB_HOST= -e DB_USERNAME= -e DB_PASSWORD= \
  analytic-new-app-1 php artisan test "$@"
