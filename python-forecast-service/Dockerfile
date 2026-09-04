FROM python:3.12-slim

WORKDIR /app

COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

COPY forecast/ forecast/

# Однократный запуск расчёта (п.5.3 ТЗ). Планирование — задачей cron хоста/оркестратора
# (после iiko:sync на стороне Laravel), а не долгоживущим процессом внутри контейнера:
#   docker run --rm --env-file .env forecast-service
CMD ["python", "-m", "forecast.main"]
