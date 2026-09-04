#!/bin/bash
# Экспорт fact_forecast_results из analytic-new (Postgres) в MinIO (Parquet) +
# пересоздание внешней ClickHouse-таблицы поверх него. Соответствует п.3.1 ТЗ
# («ClickHouse должен автоматически считывать обновлённые Parquet-файлы через
# ... внешние таблицы»). Источник - другой, независимый проект (analytic-new);
# единственная связь между ними - этот дамп, никакого сетевого коннекта между
# проектами нет специально, чтобы не смешивать их инфраструктуры.
set -euo pipefail
cd "$(dirname "$0")/.."
set -a; source .env; set +a

echo "[1/3] Выгружаю fact_forecast_results из analytic-new..."
docker exec analytic-new-db-1 psql -U analytic_new -d analytic_new -c "\copy (SELECT r.id, p.name AS product_name, p.abc_group, r.status, r.logistician, r.days_of_supply, r.target_stock_days, r.calculated_at FROM fact_forecast_results r JOIN dim_products p ON p.id = r.product_id ORDER BY r.id) TO STDOUT WITH CSV HEADER" > data/forecast_results.csv
echo "    $(wc -l < data/forecast_results.csv) строк (с заголовком)"

echo "[2/3] CSV -> Parquet -> MinIO..."
docker run --rm \
  --network ai_analytics_internal \
  -v "$(pwd)/data:/data" \
  -e MINIO_HOST=minio \
  -e MINIO_BUCKET="$MINIO_BUCKET" \
  -e MINIO_ROOT_USER="$MINIO_ROOT_USER" \
  -e MINIO_ROOT_PASSWORD="$MINIO_ROOT_PASSWORD" \
  -v "$(pwd)/scripts/to_parquet_and_upload.py:/app.py:ro" \
  python:3.12-slim \
  sh -c "pip install --quiet --no-cache-dir pandas pyarrow boto3 && python /app.py"

echo "[3/3] Пересоздаю внешнюю таблицу в ClickHouse..."
docker exec ai-analytics-platform-clickhouse-1 clickhouse-client \
  --user "$CLICKHOUSE_USER" --password "$CLICKHOUSE_PASSWORD" \
  --multiquery --query "
    CREATE DATABASE IF NOT EXISTS $CLICKHOUSE_DB;

    DROP TABLE IF EXISTS $CLICKHOUSE_DB.forecast_results;

    CREATE TABLE $CLICKHOUSE_DB.forecast_results
    (
        id UInt64,
        product_name String,
        abc_group Nullable(String),
        status String,
        logistician Nullable(String),
        days_of_supply Nullable(Float64),
        target_stock_days Nullable(UInt16),
        calculated_at Date
    )
    ENGINE = S3(
        'http://minio:9000/$MINIO_BUCKET/forecast_results/forecast_results.parquet',
        '$MINIO_ROOT_USER', '$MINIO_ROOT_PASSWORD', 'Parquet'
    );
  "

echo "Готово. Проверка:"
docker exec ai-analytics-platform-clickhouse-1 clickhouse-client \
  --user "$CLICKHOUSE_USER" --password "$CLICKHOUSE_PASSWORD" \
  --query "SELECT status, count() FROM $CLICKHOUSE_DB.forecast_results GROUP BY status ORDER BY status"
