"""Лёгкие value-объекты — аналог app/Models и app/Services/Forecast/Data на стороне Laravel."""

from __future__ import annotations

from dataclasses import dataclass
from datetime import date

from forecast.enums import Logistician, ScenarioType, StockStatus


@dataclass(frozen=True)
class Product:
    """Аналог App\\Models\\DimProduct — только поля, нужные вычислительному слою."""

    id: int
    iiko_id: str
    abc_group: str | None
    is_manual_only: bool
    is_active: bool


@dataclass(frozen=True)
class StockBalance:
    """Аналог App\\Models\\FactStockBalance (последний снапшот по позиции)."""

    stock_current: float
    stock_in_transit: float
    snapshot_date: date


@dataclass(frozen=True)
class ConsumptionPeriod:
    """Аналог App\\Models\\FactConsumptionPeriod (один период: current | last_month)."""

    avg_daily_qty: float
    period_end: date


@dataclass(frozen=True)
class ForecastResult:
    """Аналог App\\Services\\Forecast\\Data\\ForecastResult — результат по одной позиции."""

    status: StockStatus
    scenario: ScenarioType | None = None
    d_final: float | None = None
    days_of_supply: float | None = None
    target_stock_days: int | None = None
    logistician: Logistician | None = None
