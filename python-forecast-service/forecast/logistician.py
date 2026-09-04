"""Срок доставки логиста — общая логика для calculator.py и logistics.py.

Аналог метода Logistician::deliveryDays() в app/Enums/Logistician.php. Там он
живёт на самом enum'е (через статический доступ к SysSetting-фасаду); здесь
Settings передаётся явно, поэтому вынесен в отдельную функцию, а не дублируется
в обоих сервисах.
"""

from __future__ import annotations

from forecast.enums import Logistician, ScenarioType
from forecast.settings import Settings


def delivery_days(logistician: Logistician, scenario: ScenarioType | None, settings: Settings) -> int:
    """Срок доставки логиста в днях, с надбавкой при активном сценарии «Стресс» (п.2.2 ТЗ)."""
    if logistician is Logistician.OLYA:
        base = settings.get("logistician_1_delivery_days", 62)
    else:
        base = settings.get("logistician_2_delivery_days", 90)

    if scenario is ScenarioType.STRESS:
        base += settings.get("stress_check_delay_days", 14)

    return base
