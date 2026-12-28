"""Маршрутизатор логистов и алерты (п.4 ТЗ + правила таблицы закупок v2)."""

from __future__ import annotations

from forecast.calculator import EngineSettings
from forecast.enums import Logistician, PurchaseMode, StockStatus
from forecast.models import ForecastResult, Product

ORDER_STATUSES = (StockStatus.URGENT, StockStatus.ORDER_NOW)


class LogisticsRouterService:
    def __init__(self, settings: EngineSettings):
        self._s = settings

    def assign(self, product: Product, r: ForecastResult) -> None:
        """Заполняет r.logistician / r.route_reason и итоговый заказ по выбранному каналу."""
        if r.status not in ORDER_STATUSES:
            return
        mode = product.effective_mode
        if mode is PurchaseMode.ONLY_OLYA:
            self._set(product, r, Logistician.OLYA, "ограничение: только Оля")
        elif mode is PurchaseMode.ONLY_VALERIY:
            self._set(product, r, Logistician.VALERIY, "ограничение: только Валерий")
        elif r.status is StockStatus.URGENT:
            self._set(product, r, Logistician.OLYA, "СРОЧНО — минимальный срок доставки")
        elif product.abc_group == "A":
            self._set(product, r, Logistician.OLYA, "группа A — минимальный срок доставки")
        else:
            after = (r.stock_total or 0.0) - self._s.lead_valeriy * (r.d_final or 0.0)
            if after >= 0:
                self._set(product, r, Logistician.VALERIY,
                          f"остаток к приходу через {self._s.lead_valeriy:g} дн. не уходит в минус ({after:.1f})")
            else:
                self._set(product, r, Logistician.OLYA, f"через Валерия остаток к приходу был бы {after:.1f} < 0")

    @staticmethod
    def _set(product: Product, r: ForecastResult, who: Logistician, why: str) -> None:
        r.logistician, r.route_reason = who, why
        r.order_places = r.order_places_olya if who is Logistician.OLYA else r.order_places_valeriy
        r.order_qty = r.order_places * (product.pack_size or 0.0)

    def alerts(self, product: Product, r: ForecastResult) -> list[str]:
        """Предупреждения, которых нет в таблице: запас короче срока доставки у «ручных» позиций."""
        out: list[str] = []
        mode = product.effective_mode
        manual_like = mode is PurchaseMode.DO_NOT_BUY or mode.is_manual or r.status is StockStatus.NO_CONSUMPTION
        if manual_like:
            if not r.d_final:
                out.append(
                    "нет остатка и нет истории расхода — проверить вручную"
                    if not r.stock_total
                    else "нет данных о расходе — прогноз невозможен"
                )
            elif r.days_of_supply is not None and r.days_of_supply < self._s.lead_olya:
                out.append(
                    f"запаса на {r.days_of_supply:.0f} дн. — меньше срока доставки Оли ({self._s.lead_olya:g}); "
                    f"режим «{mode.value}» заказ не создаёт"
                )
        if product.pack_size is None or product.pack_size <= 0:
            out.append("не указана фасовка — заказ в местах не посчитан")
        return out
