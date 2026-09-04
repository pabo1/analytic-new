"""Порт tests/Feature/LogisticsRouterServiceTest.php."""

from __future__ import annotations

from forecast.enums import Logistician, ScenarioType, StockStatus
from forecast.logistics import LogisticsRouterService
from forecast.models import ForecastResult
from tests.conftest import make_product


def test_no_routing_for_can_wait_status(settings):
    router = LogisticsRouterService(settings)
    product = make_product(abc_group="C")
    result = ForecastResult(status=StockStatus.CAN_WAIT, days_of_supply=200.0)

    assert router.assign(product, result) is None


def test_no_routing_for_manual_only_status(settings):
    router = LogisticsRouterService(settings)
    product = make_product(is_manual_only=True)
    result = ForecastResult(status=StockStatus.MANUAL_ONLY)

    assert router.assign(product, result) is None


def test_group_a_always_routed_to_olya(settings):
    router = LogisticsRouterService(settings)
    product = make_product(abc_group="A")
    # Даже с большим запасом (было бы достаточно для Валерия) — группа A всегда идёт к Оле.
    result = ForecastResult(status=StockStatus.PREPARE, days_of_supply=100.0)

    assert router.assign(product, result) is Logistician.OLYA


def test_urgent_status_always_routed_to_olya_regardless_of_group(settings):
    router = LogisticsRouterService(settings)
    product = make_product(abc_group="C")
    result = ForecastResult(status=StockStatus.URGENT, days_of_supply=10.0)

    assert router.assign(product, result) is Logistician.OLYA


def test_non_a_group_with_enough_buffer_routed_to_valeriy(settings):
    router = LogisticsRouterService(settings)
    product = make_product(abc_group="B")
    # Days_of_Supply 95 ≥ срок Валерия (90) — можно отложить без риска ухода в минус.
    result = ForecastResult(status=StockStatus.PREPARE, days_of_supply=95.0, scenario=ScenarioType.SAFE)

    assert router.assign(product, result) is Logistician.VALERIY


def test_non_a_group_without_enough_buffer_routed_to_olya(settings):
    router = LogisticsRouterService(settings)
    product = make_product(abc_group="B")
    # Days_of_Supply 70 < срок Валерия (90) — не хватит, если выбрать медленный канал.
    result = ForecastResult(status=StockStatus.ORDER_NOW, days_of_supply=70.0)

    assert router.assign(product, result) is Logistician.OLYA
