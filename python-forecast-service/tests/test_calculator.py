"""Порт tests/Feature/ForecastCalculationServiceTest.php — те же кейсы, те же числа,
чтобы поведение PHP- и Python-версии было доказуемо идентичным (см. README.md)."""

from __future__ import annotations

import pytest

from forecast.calculator import ForecastCalculationService
from forecast.enums import ScenarioType, StockStatus
from tests.conftest import make_product, make_settings, period, stock


def test_manual_only_product_short_circuits_to_manual_only_status(settings):
    service = ForecastCalculationService(settings)
    product = make_product(is_manual_only=True)

    result = service.calculate(product, None, None, None)

    assert result.status is StockStatus.MANUAL_ONLY
    assert result.d_final is None
    assert result.days_of_supply is None


def test_missing_statistics_results_in_manual_review(settings):
    service = ForecastCalculationService(settings)
    product = make_product()

    result = service.calculate(product, None, None, None)

    assert result.status is StockStatus.MANUAL_REVIEW


def test_zero_consumption_results_in_manual_review(settings):
    service = ForecastCalculationService(settings)
    product = make_product()

    result = service.calculate(product, stock(100), period(0), period(0))

    assert result.status is StockStatus.MANUAL_REVIEW


def test_safe_scenario_urgent_status(settings):
    """Safe: D_base = max(current, last_month) = 5. D_final = 5 × 1.10 = 5.5.
    Days_of_Supply = 50 / 5.5 ≈ 9.09 ≤ 62 (Оля) → СРОЧНО."""
    service = ForecastCalculationService(settings)
    product = make_product(abc_group="A")

    result = service.calculate(product, stock(50, 0), period(5), period(5))

    assert result.scenario is ScenarioType.SAFE
    assert result.d_final == pytest.approx(5.5, abs=0.0001)
    assert result.days_of_supply == pytest.approx(9.0909, abs=0.001)
    assert result.status is StockStatus.URGENT


def test_safe_scenario_order_now_status(settings):
    """Days_of_Supply = 400 / 5.5 ≈ 72.7 — между 62 (Оля) и 90 (Валерий)."""
    service = ForecastCalculationService(settings)
    product = make_product(abc_group="B")

    result = service.calculate(product, stock(380, 20), period(5), period(5))

    assert result.status is StockStatus.ORDER_NOW


def test_target_stock_days_takes_priority_over_delivery_day_thresholds(settings):
    """Group B: target_stock_days = 75. Days_of_Supply ≈ 96.4 ≥ 75 → МОЖНО ПОДОЖДАТЬ,
    хотя 96.4 также попадает в диапазон логистов (90-104, иначе — ПОДГОТОВИТЬ)."""
    service = ForecastCalculationService(settings)
    product = make_product(abc_group="B")

    result = service.calculate(product, stock(530, 0), period(5), period(5))

    assert result.status is StockStatus.CAN_WAIT


def test_below_delivery_threshold_but_above_group_target_is_can_wait(settings):
    """Group C: target = 60. Days_of_Supply = 385 / 5.5 = 70 — по срокам логистов это
    было бы ЗАКАЗАТЬ СЕЙЧАС (62 < 70 ≤ 90), но 70 уже выше target группы C (60)."""
    service = ForecastCalculationService(settings)
    product = make_product(abc_group="C")

    result = service.calculate(product, stock(385, 0), period(5), period(5))

    assert result.status is StockStatus.CAN_WAIT


def test_stress_scenario_extends_delivery_thresholds_by_stress_check_delay():
    """Без ABC-группы статус целиком определяется сроками логистов — «Стресс» добавляет
    stress_check_delay_days (14) к обоим срокам. Days_of_Supply = 1012 / 10.12 = 100:
    без сдвига это ПОДГОТОВИТЬ (90 < 100 ≤ 104), со сдвигом — ЗАКАЗАТЬ СЕЙЧАС (76 < 100 ≤ 104)."""
    settings = make_settings({"active_scenario": "stress"})
    service = ForecastCalculationService(settings)
    product = make_product(abc_group=None)
    # current = last_month = 8 → base_max = 8. stress ×1.15 → 9.2. seasonal ×1.10 → 10.12.
    result = service.calculate(product, stock(1012, 0), period(8), period(8))

    assert result.d_final == pytest.approx(10.12, abs=0.0001)
    assert result.status is StockStatus.ORDER_NOW


def test_safe_scenario_can_wait_status(settings):
    """Days_of_Supply = 1000 / 5.5 ≈ 181.8 — выше 104."""
    service = ForecastCalculationService(settings)
    product = make_product(abc_group="C")

    result = service.calculate(product, stock(1000, 0), period(5), period(5))

    assert result.status is StockStatus.CAN_WAIT


def test_prepare_status_is_reachable_when_group_target_exceeds_slow_delivery_days():
    """ПОДГОТОВИТЬ достижим, когда target_stock_days группы настроен выше срока Валерия
    (в дефолтных сидах этого не бывает). Group B target поднят до 200,
    Days_of_Supply ≈ 96.4 — между 90 и 90+14=104, ниже нового target."""
    settings = make_settings({"abc_target_days_b": "200"})
    service = ForecastCalculationService(settings)
    product = make_product(abc_group="B")

    result = service.calculate(product, stock(530, 0), period(5), period(5))

    assert result.status is StockStatus.PREPARE


def test_minimal_scenario_applies_090_factor_to_base_average():
    """current=4, last_month=6 → base_avg = 4*0.5+6*0.5 = 5. minimal = 5*0.90=4.5.
    seasonal ×1.10 → 4.95."""
    settings = make_settings({"active_scenario": "minimal"})
    service = ForecastCalculationService(settings)
    product = make_product()

    result = service.calculate(product, stock(100, 0), period(4), period(6))

    assert result.d_final == pytest.approx(4.95, abs=0.0001)


def test_stress_scenario_applies_115_factor_to_base_max():
    """current=4, last_month=6 → base_max = 6. stress = 6*1.15=6.9. seasonal ×1.10 → 7.59."""
    settings = make_settings({"active_scenario": "stress"})
    service = ForecastCalculationService(settings)
    product = make_product()

    result = service.calculate(product, stock(100, 0), period(4), period(6))

    assert result.d_final == pytest.approx(7.59, abs=0.0001)
