"""Лёгкие value-объекты — аналог app/Models на стороне Laravel (только то, что нужно расчёту)."""

from __future__ import annotations

from dataclasses import dataclass, field
from datetime import date

from forecast.enums import Logistician, PurchaseMode, ScenarioType, StockStatus

BRANCHES = ("istiklol", "siti", "zavodskaya")  # Истиклол, Сити, Заводская
PERIODS = ("current", "m1", "m2")


@dataclass(frozen=True)
class Product:
    """Аналог App\\Models\\DimProduct."""

    id: int
    iiko_id: str
    abc_group: str | None
    is_manual_only: bool
    is_active: bool
    pack_size: float = 1.0  # единиц в «месте»
    purchase_mode: PurchaseMode = PurchaseMode.AUTO
    manual_forecast: float | None = None  # ручной прогноз / день, перекрывает расчёт
    current_days_override: int | None = None  # переопределение «дней текущего периода»

    @property
    def effective_mode(self) -> PurchaseMode:
        # Исторический флаг is_manual_only == «НЕ ЗАКУПАТЬ».
        return PurchaseMode.DO_NOT_BUY if self.is_manual_only else self.purchase_mode


@dataclass(frozen=True)
class StockBalance:
    """Аналог App\\Models\\FactStockBalance (последний снапшот по позиции)."""

    stock_current: float  # остаток в iiko
    stock_in_transit: float  # в пути / таможня
    snapshot_date: date
    stock_unposted: float = 0.0  # приход не внесён в iiko

    @property
    def total(self) -> float:
        return self.stock_current + self.stock_in_transit + self.stock_unposted


@dataclass(frozen=True)
class BranchConsumption:
    """Расход по точкам: qty[(branch, period)] — расход за период (не в день)."""

    qty: dict[tuple[str, str], float] = field(default_factory=dict)

    def get(self, branch: str, period: str) -> float:
        return self.qty.get((branch, period), 0.0) or 0.0


@dataclass
class ForecastResult:
    """Результат по одной позиции (поля fact_forecast_results)."""

    status: StockStatus
    scenario: ScenarioType | None = None
    d_final: float | None = None  # принятый расход / день
    base_rate: float | None = None
    safe_rate: float | None = None
    days_of_supply: float | None = None
    target_stock_days: int | None = None
    lead_days: int | None = None
    stock_total: float | None = None
    decision_date: date | None = None
    stock_at_arrival: float | None = None
    stock_at_delay: float | None = None
    order_places_olya: int = 0  # заказ в местах, если везти через Олю
    order_places_valeriy: int = 0  # ... через Валерия
    order_places: int = 0  # заполняет маршрутизатор — по выбранному каналу
    order_qty: float = 0.0
    logistician: Logistician | None = None
    route_reason: str | None = None
    alerts: list[str] = field(default_factory=list)
