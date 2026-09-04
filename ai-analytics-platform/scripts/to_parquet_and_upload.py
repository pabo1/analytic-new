"""Конвертирует CSV в Parquet и заливает в MinIO (Data Lake, п.2 ТЗ).

Запускается внутри одноразового python-контейнера, подключённого к сети
ai_analytics_internal (см. export_forecast_to_lake.sh) - только эта часть
трогает pandas/pyarrow/boto3, чтобы не тащить их в постоянные образы.
"""
import os

import boto3
import pandas as pd

CSV_PATH = "/data/forecast_results.csv"
PARQUET_PATH = "/data/forecast_results.parquet"
BUCKET = os.environ["MINIO_BUCKET"]
OBJECT_KEY = "forecast_results/forecast_results.parquet"

df = pd.read_csv(CSV_PATH, parse_dates=["calculated_at"])
df.to_parquet(PARQUET_PATH, engine="pyarrow", index=False)
print(f"Parquet: {len(df)} строк -> {PARQUET_PATH}")

s3 = boto3.client(
    "s3",
    endpoint_url=f"http://{os.environ['MINIO_HOST']}:9000",
    aws_access_key_id=os.environ["MINIO_ROOT_USER"],
    aws_secret_access_key=os.environ["MINIO_ROOT_PASSWORD"],
)

existing = [b["Name"] for b in s3.list_buckets().get("Buckets", [])]
if BUCKET not in existing:
    s3.create_bucket(Bucket=BUCKET)
    print(f"Бакет {BUCKET} создан")

s3.upload_file(PARQUET_PATH, BUCKET, OBJECT_KEY)
print(f"Загружено в MinIO: s3://{BUCKET}/{OBJECT_KEY}")
