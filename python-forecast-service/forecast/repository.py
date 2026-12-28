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


def fetch_latest_branch_consumption(conn) -> dict[int, BranchConsumption]:
    """Расход по точкам из самой свежей выгрузки (as_of) каждой позиции."""
    with conn.cursor(cursor_factory=psycopg2.extras.DictCursor) as cur:
        cur.execute(
            """
            SELECT c.product_id, c.branch, c.period, c.qty
            FROM fact_consumption_branch c
            JOIN (
                SELECT product_id, MAX(as_of) AS as_of
                FROM fact_consumption_branch GROUP BY product_id
            ) last ON last.product_id = c.product_id AND last.as_of = c.as_of
            """
        )
        rows = cur.fetchall()

    grouped: dict[int, dict[tuple[str, str], float]] = {}
    for row in rows:
        grouped.setdefault(row["product_id"], {})[(row["branch"], row["period"])] = float(row["qty"])
    return {pid: BranchConsumption(qty) for pid, qty in grouped.items()}


def upsert_forecast_result(conn, product_id: int, calculated_at: date, r: ForecastResult) -> None:
    with conn.cursor() as cur:
        cur.execute(
            """
            INSERT INTO fact_forecast_results
                (product_id, calculated_at, scenario, d_final, base_rate, safe_rate, days_of_supply,
                 target_stock_days, lead_days, stock_total, decision_date, stock_at_arrival, stock_at_delay,
                 status, logistician, route_reason, order_places, order_qty, alerts, created_at, updated_at)
            VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, now(), now())
            ON CONFLICT (product_id, calculated_at) DO UPDATE SET
                scenario = EXCLUDED.scenario, d_final = EXCLUDED.d_final,
                base_rate = EXCLUDED.base_rate, safe_rate = EXCLUDED.safe_rate,
                days_of_supply = EXCLUDED.days_of_supply, target_stock_days = EXCLUDED.target_stock_days,
                lead_days = EXCLUDED.lead_days, stock_total = EXCLUDED.stock_total,
                decision_date = EXCLUDED.decision_date, stock_at_arrival = EXCLUDED.stock_at_arrival,
                stock_at_delay = EXCLUDED.stock_at_delay, status = EXCLUDED.status,
                logistician = EXCLUDED.logistician, route_reason = EXCLUDED.route_reason,
                order_places = EXCLUDED.order_places, order_qty = EXCLUDED.order_qty,
                alerts = EXCLUDED.alerts, updated_at = now()
            """,
            (
                product_id, calculated_at,
                r.scenario.value if r.scenario else None,
                r.d_final, r.base_rate, r.safe_rate, r.days_of_supply, r.target_stock_days,
                r.lead_days, r.stock_total, r.decision_date, r.stock_at_arrival, r.stock_at_delay,
                r.status.value,
                r.logistician.value if r.logistician else None,
                r.route_reason, r.order_places, r.order_qty,
                " | ".join(r.alerts) or None,
            ),
        )
