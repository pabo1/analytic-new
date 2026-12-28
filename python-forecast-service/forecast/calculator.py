"""Расчёт прогноза, статуса и заказа по позиции — логика таблицы закупок (v2).

Перенос формул листа «Данные и расчет» (колонки Excel указаны в комментариях).
Проверяется тестом сверки с эталоном Excel: tests/test_vs_excel.py.
Расчёт — чистая функция: без БД, без iiko, ничего не пишет.
"""

from __future__ import annotations

import math
from dataclasses import dataclass
from datetime import date, timedelta

from forecast.enums import PurchaseMode, ScenarioType, StockStatus
from forecast.models import BRANCHES, BranchConsumption, ForecastResult, Product, StockBalance
from forecast.settings import Settings


@dataclass(frozen=True)
class EngineSettings:
    """Параметры расчёта (лист «Настройки»)."""

    current_days: float  # B7  дней текущего периода
    scenario: ScenarioType  # B8
    prepare_horizon: float  # B9
    delay_stress: float  # B10
    peak_coef: float  # B11
    season_coef: float  # B12
    lead_olya: float  # B13
    lead_valeriy: float  # B14
    w_current: float  # B15
    w_last: float  # B16
    target_days: dict  # {"A": 90, "B": 75, "C": 60}  B18..B20
    period_normal: dict  # {(branch, "m1"|"m2"): bool}  учитывать ли период (B39..B44)
    period_days: dict  # {(branch, "m1"|"m2"): float}  дней в периоде (B45..B50)
    minimal_factor: float = 0.90
    stress_factor: float = 1.15

    @classmethod
    def from_settings(cls, s: Settings) -> "EngineSettings":
        normal, days = {}, {}
        for b in BRANCHES:
            for p in ("m1", "m2"):
                normal[(b, p)] = s.get(f"period_kind_{b}_{p}", "normal") == "normal"
                days[(b, p)] = s.get(f"period_days_{b}_{p}", 31)
        return cls(
            current_days=s.get("current_period_days", 3),
            scenario=ScenarioType(s.get("active_scenario", "safe")),
            prepare_horizon=s.get("horizon_prepare_order_days", 14),
            delay_stress=s.get("stress_check_delay_days", 14),
            peak_coef=s.get("peak_period_factor", 1.0),
            season_coef=s.get("seasonal_factor", 1.0),
            lead_olya=s.get("logistician_1_delivery_days", 62),
            lead_valeriy=s.get("logistician_2_delivery_days", 90),
            w_current=s.get("weight_current_period", 0.5),
            w_last=s.get("weight_last_full_month", 0.5),
            target_days={
                "A": s.get("abc_target_days_a", 90),
                "B": s.get("abc_target_days_b", 75),
                "C": s.get("abc_target_days_c", 60),
            },
            period_normal=normal,
            period_days=days,
            minimal_factor=s.get("scenario_minimal_factor", 0.90),
            stress_factor=s.get("scenario_stress_factor", 1.15),
        )


def _ceil(x: float) -> int:
    return math.ceil(x - 1e-12)


class ForecastCalculationService:
    def __init__(self, settings: Settings):
        self._settings = settings

    def calculate(
        self,
        product: Product,
        stock: StockBalance | None,
        current: ConsumptionPeriod | None,
        last_month: ConsumptionPeriod | None,
    ) -> ForecastResult:
        if product.is_manual_only:
            return ForecastResult(status=StockStatus.MANUAL_ONLY)

        if stock is None or current is None or last_month is None:
            return ForecastResult(status=StockStatus.MANUAL_REVIEW)

        target_stock_days = self._target_stock_days(product)
        scenario = ScenarioType(self._settings.get("active_scenario", ScenarioType.SAFE.value))
        d_final = self._calculate_d_final(scenario, current.avg_daily_qty, last_month.avg_daily_qty)

        if d_final <= 0.0:
            return ForecastResult(
                status=StockStatus.MANUAL_REVIEW,
                scenario=scenario,
                d_final=d_final,
                target_stock_days=target_stock_days,
            )

        days_of_supply = (stock.stock_current + stock.stock_in_transit) / d_final
        status = self._resolve_status(days_of_supply, target_stock_days, scenario)

        return ForecastResult(
            status=status,
            scenario=scenario,
            d_final=d_final,
            days_of_supply=days_of_supply,
            target_stock_days=target_stock_days,
        )

    def _target_stock_days(self, product: Product) -> int | None:
        """Целевой запас в днях для ABC-группы позиции (п.2.1 ТЗ)."""
        if product.abc_group == "A":
            return self._settings.get("abc_target_days_a", 90)
        if product.abc_group == "B":
            return self._settings.get("abc_target_days_b", 75)
        if product.abc_group == "C":
            return self._settings.get("abc_target_days_c", 60)
        return None

    def _calculate_d_final(self, scenario: ScenarioType, d_current: float, d_last_month: float) -> float:
        """D_final = (Выбранный сценарий) × Коэффициент пикового периода × Сезонный коэффициент."""
        weight_current = self._settings.get("weight_current_period", 0.5)
        weight_last_month = self._settings.get("weight_last_full_month", 0.5)

        d_base_avg = d_current * weight_current + d_last_month * weight_last_month
        d_base_max = max(d_current, d_last_month)

        if scenario is ScenarioType.MINIMAL:
            d_base = d_base_avg * self._settings.get("scenario_minimal_factor", 0.90)
        elif scenario is ScenarioType.BASE:
            d_base = d_base_avg
        elif scenario is ScenarioType.SAFE:
            d_base = d_base_max
        else:  # ScenarioType.STRESS
            d_base = d_base_max * self._settings.get("scenario_stress_factor", 1.15)

        peak_factor = self._settings.get("peak_period_factor", 1.0)
        seasonal_factor = self._settings.get("seasonal_factor", 1.0)

        return d_base * peak_factor * seasonal_factor

    def _resolve_status(
        self,
        days_of_supply: float,
        target_stock_days: int | None,
        scenario: ScenarioType,
    ) -> StockStatus:
        """Матрица статусов (п.3.2 ТЗ). См. комментарий в ForecastCalculationService.php:
        у групп A/B/C target (90/75/60) не превышает срок Валерия (90), поэтому
        статус ПОДГОТОВИТЬ почти не встречается — это свойство констант из ТЗ.
        """
        if target_stock_days is not None and days_of_supply >= target_stock_days:
            return StockStatus.CAN_WAIT

        fast_delivery_days = delivery_days(Logistician.OLYA, scenario, self._settings)
        slow_delivery_days = delivery_days(Logistician.VALERIY, scenario, self._settings)
        prepare_horizon_days = self._settings.get("horizon_prepare_order_days", 14)

        if days_of_supply <= fast_delivery_days:
            return StockStatus.URGENT
        if days_of_supply <= slow_delivery_days:
            return StockStatus.ORDER_NOW
        if days_of_supply <= slow_delivery_days + prepare_horizon_days:
            return StockStatus.PREPARE
        return StockStatus.CAN_WAIT
