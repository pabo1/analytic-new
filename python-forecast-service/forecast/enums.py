"""Перечисления, зеркалирующие app/Enums/*.php (Laravel-приложение)."""

from __future__ import annotations

from enum import Enum


class ScenarioType(str, Enum):
    """Глобальные сценарии расчёта расхода (п.2.3 ТЗ)."""

    MINIMAL = "minimal"
    BASE = "base"
    SAFE = "safe"
    STRESS = "stress"


class ConsumptionPeriodType(str, Enum):
    """Периоды для расчёта дневного расхода (п.2.3 ТЗ)."""

    CURRENT = "current"
    LAST_MONTH = "last_month"


class StockStatus(str, Enum):
    """Матрица статусов по Days_of_Supply (п.3.2 ТЗ)."""

    URGENT = "urgent"  # СРОЧНО
    ORDER_NOW = "order_now"  # ЗАКАЗАТЬ СЕЙЧАС
    PREPARE = "prepare"  # ПОДГОТОВИТЬ
    CAN_WAIT = "can_wait"  # МОЖНО ПОДОЖДАТЬ
    MANUAL_REVIEW = "manual_review"  # РУЧНОЙ КОНТРОЛЬ
    MANUAL_ONLY = "manual_only"  # НЕ ЗАКУПАТЬ (MANUAL_ONLY)
    NO_CONSUMPTION = "no_consumption"  # НЕТ РАСХОДА (прогноз = 0, считать нечего)

    def requires_logistics_routing(self) -> bool:
        """Статусы, для которых запускается маршрутизатор логистов (п.4 ТЗ).

        Как и на стороне Laravel, сюда включён ПОДГОТОВИТЬ — см. комментарий
        к StockStatus::requiresLogisticsRouting() в app/Enums/StockStatus.php.
        """
        return self in (StockStatus.URGENT, StockStatus.ORDER_NOW, StockStatus.PREPARE)


class Logistician(str, Enum):
    """Каналы доставки (п.2.2, п.4 ТЗ)."""

    OLYA = "olya"
    VALERIY = "valeriy"


class PurchaseMode(str, Enum):
    """Режим закупки позиции (колонка «Режим закупки» таблицы закупок)."""

    AUTO = "auto"  # канал выбирает маршрутизатор
    ONLY_OLYA = "only_olya"  # жёсткое ограничение: только Оля (напр., нужен сертификат)
    ONLY_VALERIY = "only_valeriy"  # жёсткое ограничение: только Валерий
    DO_NOT_BUY = "do_not_buy"  # НЕ ЗАКУПАТЬ: заказ не создаётся (но алерт по запасу остаётся)
    NOT_COUNTED = "not_counted"  # не считать
    MANUAL_CALC = "manual_calc"  # ручной расчёт
    NEW_ITEM = "new_item"  # новый товар, истории расхода ещё нет

    @property
    def is_manual(self) -> bool:
        return self in (PurchaseMode.NOT_COUNTED, PurchaseMode.MANUAL_CALC, PurchaseMode.NEW_ITEM)
