"""Чтение/запись в DWH (PostgreSQL) — та же схема, что заведена миграциями Laravel
(sys_settings, dim_products, fact_stock_balances, fact_consumption_periods,
fact_forecast_results). Этот сервис ничего не пишет в sys_settings/dim_products/
fact_stock_balances/fact_consumption_periods — они населяются `php artisan iiko:sync`
на стороне Laravel; сюда — только чтение и запись в fact_forecast_results.
"""

from __future__ import annotations

from datetime import date

import psycopg2
import psycopg2.extras

from forecast.enums import PurchaseMode
from forecast.models import BranchConsumption, ForecastResult, Product, StockBalance
from forecast.settings import Settings


def load_settings(conn) -> Settings:
    with conn.cursor() as cur:
        cur.execute("SELECT key, value, type FROM sys_settings")
        rows = cur.fetchall()
    return Settings(rows)


def fetch_active_products(conn) -> list[Product]:
    with conn.cursor(cursor_factory=psycopg2.extras.DictCursor) as cur:
        cur.execute(
            """
            SELECT id, iiko_id, abc_group, is_manual_only, is_active,
                   pack_size, purchase_mode, manual_forecast, current_days_override
            FROM dim_products
            WHERE is_active = true
            ORDER BY id
            """
        )
        rows = cur.fetchall()

    return [
        Product(
            id=row["id"],
            iiko_id=row["iiko_id"],
            abc_group=row["abc_group"],
            is_manual_only=bool(row["is_manual_only"]),
            is_active=bool(row["is_active"]),
            pack_size=float(row["pack_size"]) if row["pack_size"] is not None else 0.0,
            purchase_mode=PurchaseMode(row["purchase_mode"] or "auto"),
            manual_forecast=float(row["manual_forecast"]) if row["manual_forecast"] is not None else None,
            current_days_override=row["current_days_override"],
        )
        for row in rows
    ]


def fetch_latest_stock_balances(conn) -> dict[int, StockBalance]:
    """Последний снапшот остатков по каждой позиции (аналог ->stockBalances()->latest()->first())."""
    with conn.cursor(cursor_factory=psycopg2.extras.DictCursor) as cur:
        cur.execute(
            """
            SELECT DISTINCT ON (product_id)
                product_id, stock_current, stock_in_transit, stock_unposted, snapshot_date
            FROM fact_stock_balances
            ORDER BY product_id, snapshot_date DESC
            """
        )
        rows = cur.fetchall()

    return {
        row["product_id"]: StockBalance(
            stock_current=float(row["stock_current"]),
            stock_in_transit=float(row["stock_in_transit"]),
            stock_unposted=float(row["stock_unposted"] or 0),
            snapshot_date=row["snapshot_date"],
        )
        for row in rows
    }


def fetch_latest_consumption_periods(conn, period_type: str) -> dict[int, ConsumptionPeriod]:
    """Последний период заданного типа (current | last_month) по каждой позиции."""
    with conn.cursor(cursor_factory=psycopg2.extras.DictCursor) as cur:
        cur.execute(
            """
            SELECT DISTINCT ON (product_id)
                product_id, avg_daily_qty, period_end
            FROM fact_consumption_periods
            WHERE period_type = %s
            ORDER BY product_id, period_end DESC
            """,
            (period_type,),
        )
        rows = cur.fetchall()

    return {
        row["product_id"]: ConsumptionPeriod(
            avg_daily_qty=float(row["avg_daily_qty"]),
            period_end=row["period_end"],
        )
        for row in rows
    }


def upsert_forecast_result(
    conn,
    product_id: int,
    calculated_at: date,
    result: ForecastResult,
    logistician: Logistician | None,
) -> None:
    with conn.cursor() as cur:
        cur.execute(
            """
            INSERT INTO fact_forecast_results
                (product_id, calculated_at, scenario, d_final, days_of_supply,
                 target_stock_days, status, logistician, created_at, updated_at)
            VALUES (%s, %s, %s, %s, %s, %s, %s, %s, now(), now())
            ON CONFLICT (product_id, calculated_at) DO UPDATE SET
                scenario = EXCLUDED.scenario,
                d_final = EXCLUDED.d_final,
                days_of_supply = EXCLUDED.days_of_supply,
                target_stock_days = EXCLUDED.target_stock_days,
                status = EXCLUDED.status,
                logistician = EXCLUDED.logistician,
                updated_at = now()
            """,
            (
                product_id,
                calculated_at,
                result.scenario.value if result.scenario else None,
                result.d_final,
                result.days_of_supply,
                result.target_stock_days,
                result.status.value,
                logistician.value if logistician else None,
            ),
        )
