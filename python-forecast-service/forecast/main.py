"""Точка входа — аналог `php artisan forecast:calculate` (CalculateForecastCommand.php),
только на Python, как и требует п.5.3 ТЗ ("Вычислительный слой").

Запускать по расписанию (cron/Docker) после `php artisan iiko:sync` на стороне
Laravel — этот сервис ничего сам из iiko не тянет, только читает уже
синхронизированные таблицы DWH и пишет fact_forecast_results.

Использование:
    python -m forecast.main
"""

from __future__ import annotations

import sys
from datetime import date

import psycopg2

from forecast.calculator import ForecastCalculationService
from forecast.config import database_dsn
from forecast.logistics import LogisticsRouterService
from forecast.repository import (
    fetch_active_products,
    fetch_latest_consumption_periods,
    fetch_latest_stock_balances,
    load_settings,
    upsert_forecast_result,
)


def run() -> int:
    calculated_at = date.today()

    conn = psycopg2.connect(database_dsn())
    try:
        settings = load_settings(conn)
        calculator = ForecastCalculationService(settings)
        router = LogisticsRouterService(settings)

        products = fetch_active_products(conn)
        stock_by_product = fetch_latest_stock_balances(conn)
        current_by_product = fetch_latest_consumption_periods(conn, "current")
        last_month_by_product = fetch_latest_consumption_periods(conn, "last_month")

        count = 0
        for product in products:
            result = calculator.calculate(
                product,
                stock_by_product.get(product.id),
                current_by_product.get(product.id),
                last_month_by_product.get(product.id),
            )
            logistician = router.assign(product, result)

            upsert_forecast_result(conn, product.id, calculated_at, result, logistician)
            count += 1

        conn.commit()
        print(f"Рассчитано позиций: {count}")
        return 0
    except Exception:
        conn.rollback()
        raise
    finally:
        conn.close()


if __name__ == "__main__":
    sys.exit(run())
