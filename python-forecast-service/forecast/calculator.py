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
    def __init__(self, settings: EngineSettings):
        self._s = settings

    def _hist_rate(self, cons: BranchConsumption, period: str) -> float:
        """O / P: суммарный дневной расход по точкам за M-1 / M-2 (только «нормальные» периоды)."""
        total = 0.0
        for b in BRANCHES:
            q = cons.get(b, period)
            if q > 0 and self._s.period_normal[(b, period)]:
                total += q / self._s.period_days[(b, period)]
        return total

    def calculate(
        self,
        product: Product,
        stock: StockBalance | None,
        cons: BranchConsumption | None,
        as_of: date,
    ) -> ForecastResult:
        s = self._s
        mode = product.effective_mode
        if stock is None:
            return ForecastResult(status=StockStatus.MANUAL_REVIEW)
        cons = cons or BranchConsumption()

        x = stock.total  # X: остаток + не внесено + в пути
        days = product.current_days_override or s.current_days  # Y
        cur = sum(cons.get(b, "current") for b in BRANCHES)
        z = cur / days if days else 0.0  # Z: текущий / день
        o = self._hist_rate(cons, "m1")  # O: последний месяц / день
        p = max(z, o, self._hist_rate(cons, "m2"))  # P: пик / день
        aa = z * s.w_current + o * s.w_last  # AA: базовый
        manual = product.manual_forecast
        ab = manual if manual is not None else max(z, o, p * s.peak_coef) * s.season_coef  # AB: безопасный
        if manual is not None:  # AC: принятый расход
            ac = manual
        elif s.scenario is ScenarioType.MINIMAL:
            ac = aa * s.minimal_factor
        elif s.scenario is ScenarioType.BASE:
            ac = aa
        elif s.scenario is ScenarioType.SAFE:
            ac = ab
        else:
            ac = ab * s.stress_factor
        u = s.target_days.get((product.abc_group or "")[:1], 0)  # U: целевой запас
        pack = product.pack_size or 0.0

        # Канал для срока доставки: только Валерий — его срок, иначе (Оля / авто) — срок Оли.
        lead = s.lead_valeriy if mode is PurchaseMode.ONLY_VALERIY else s.lead_olya  # AE
        ad = x / ac if ac else None  # AD: дней хватит
        af = max(0.0, ad - lead - u) if ad is not None else None  # AF: дней до решения
        ag = as_of + timedelta(days=_ceil(af)) if af is not None else None  # AG: дата решения
        ah = x - lead * ac  # AH: остаток при приходе
        ai = x - (lead + s.delay_stress) * ac  # AI: остаток при задержке

        if mode is PurchaseMode.DO_NOT_BUY:  # AJ: статус
            status = StockStatus.MANUAL_ONLY
        elif mode.is_manual:
            status = StockStatus.MANUAL_REVIEW
        elif ac == 0:
            status = StockStatus.NO_CONSUMPTION
        elif ah < 0:
            status = StockStatus.URGENT
        elif ad <= lead + u:
            status = StockStatus.ORDER_NOW
        elif af <= s.prepare_horizon:
            status = StockStatus.PREPARE
        else:
            status = StockStatus.CAN_WAIT

        def places(lead_days: float) -> int:  # AV / AZ: заказ в местах для канала
            if mode in (PurchaseMode.DO_NOT_BUY, PurchaseMode.NOT_COUNTED) or ac == 0 or pack <= 0:
                return 0
            return max(0, _ceil(((lead_days + u) * ac - x) / pack))

        olya, valeriy = places(s.lead_olya), places(s.lead_valeriy)
        order = status in (StockStatus.URGENT, StockStatus.ORDER_NOW)
        chosen = valeriy if mode is PurchaseMode.ONLY_VALERIY else olya  # AK для канала по умолчанию

        return ForecastResult(
            status=status,
            scenario=s.scenario,
            d_final=ac,
            base_rate=aa,
            safe_rate=ab,
            days_of_supply=ad,
            target_stock_days=u or None,
            lead_days=int(lead),
            stock_total=x,
            decision_date=ag,
            stock_at_arrival=ah,
            stock_at_delay=ai,
            order_places_olya=olya,
            order_places_valeriy=valeriy,
            order_places=chosen if order else 0,
            order_qty=(chosen * pack) if order else 0.0,
        )
