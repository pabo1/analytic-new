from __future__ import annotations

from datetime import date

import pytest

from forecast.models import ConsumptionPeriod, Product, StockBalance
from forecast.settings import Settings

# Значения по умолчанию — как в database/seeders/SysSettingSeeder.php.
DEFAULT_SETTING_ROWS = [
    ("abc_target_days_a", "90", "integer"),
    ("abc_target_days_b", "75", "integer"),
    ("abc_target_days_c", "60", "integer"),
    ("horizon_prepare_order_days", "14", "integer"),
    ("stress_check_delay_days", "14", "integer"),
    ("logistician_1_name", "Оля", "string"),
    ("logistician_1_delivery_days", "62", "integer"),
    ("logistician_2_name", "Валерий", "string"),
    ("logistician_2_delivery_days", "90", "integer"),
    ("weight_current_period", "0.5", "float"),
    ("weight_last_full_month", "0.5", "float"),
    ("active_scenario", "safe", "string"),
    ("scenario_minimal_factor", "0.90", "float"),
    ("scenario_stress_factor", "1.15", "float"),
    ("seasonal_factor", "1.10", "float"),
    ("peak_period_factor", "1.00", "float"),
]


@pytest.fixture
def settings() -> Settings:
    return Settings(list(DEFAULT_SETTING_ROWS))


def make_settings(overrides: dict[str, str]) -> Settings:
    rows = {key: (key, value, type_) for key, value, type_ in DEFAULT_SETTING_ROWS}
    for key, value in overrides.items():
        _, _, type_ = rows[key]
        rows[key] = (key, value, type_)
    return Settings([row for row in rows.values()])


def make_product(
    *,
    id: int = 1,
    abc_group: str | None = None,
    is_manual_only: bool = False,
    is_active: bool = True,
) -> Product:
    return Product(id=id, iiko_id=f"iiko-{id}", abc_group=abc_group, is_manual_only=is_manual_only, is_active=is_active)


def stock(current: float, in_transit: float = 0.0) -> StockBalance:
    return StockBalance(stock_current=current, stock_in_transit=in_transit, snapshot_date=date.today())


def period(avg_daily_qty: float) -> ConsumptionPeriod:
    return ConsumptionPeriod(avg_daily_qty=avg_daily_qty, period_end=date.today())
