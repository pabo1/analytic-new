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

from forecast.calculator import EngineSettings, ForecastCalculationService
from forecast.config import database_dsn
from forecast.logistics import LogisticsRouterService
from forecast.repository import (
    fetch_active_products,
    fetch_latest_branch_consumption,
    fetch_latest_stock_balances,
    load_settings,
    upsert_forecast_result,
)


def run() -> int:
    calculated_at = date.today()

    conn = psycopg2.connect(database_dsn())
    try:
        engine_settings = EngineSettings.from_settings(load_settings(conn))
        calculator = ForecastCalculationService(engine_settings)
        router = LogisticsRouterService(engine_settings)

        products = fetch_active_products(conn)
        stock_by_product = fetch_latest_stock_balances(conn)
        consumption_by_product = fetch_latest_branch_consumption(conn)

        count = 0
        for product in products:
            stock = stock_by_product.get(product.id)
            as_of = stock.snapshot_date if stock else calculated_at
            result = calculator.calculate(product, stock, consumption_by_product.get(product.id), as_of)
            router.assign(product, result)
            result.alerts = router.alerts(product, result)

            upsert_forecast_result(conn, product.id, calculated_at, result)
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
