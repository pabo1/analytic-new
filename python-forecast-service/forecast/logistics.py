"""Маршрутизатор распределения по логистам (п.4 ТЗ).

1:1 порт app/Services/Forecast/LogisticsRouterService.php.
"""

from __future__ import annotations

from forecast.enums import Logistician, StockStatus
from forecast.logistician import delivery_days
from forecast.models import ForecastResult, Product
from forecast.settings import Settings


class LogisticsRouterService:
    def __init__(self, settings: Settings):
        self._settings = settings

    def assign(self, product: Product, result: ForecastResult) -> Logistician | None:
        if not result.status.requires_logistics_routing():
            return None

        # Группа A (Критические) или статус СРОЧНО — минимальный срок доставки.
        if product.abc_group == "A" or result.status is StockStatus.URGENT:
            return Logistician.OLYA

        slow_delivery_days = delivery_days(Logistician.VALERIY, result.scenario, self._settings)

        # Запас позволяет отложить поставку без падения остатка ниже нуля — медленный канал.
        if result.days_of_supply is not None and result.days_of_supply >= slow_delivery_days:
            return Logistician.VALERIY

        return Logistician.OLYA
