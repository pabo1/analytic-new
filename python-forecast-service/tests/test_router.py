"""Маршрутизатор логистов и алерты — на синтетических позициях (расход = 10 / день, фасовка 10)."""

from __future__ import annotations

from forecast.calculator import ForecastCalculationService
from forecast.enums import Logistician, PurchaseMode, StockStatus
from forecast.logistics import LogisticsRouterService
from tests.conftest import consumption, make_engine_settings, make_product, stock


def run(product, st):
    es = make_engine_settings()
    r = ForecastCalculationService(es).calculate(product, st, consumption(30.0), st.snapshot_date)
    router = LogisticsRouterService(es)
    router.assign(product, r)
    r.alerts = router.alerts(product, r)
    return r


def test_urgent_goes_to_olya():
    r = run(make_product(), stock(100))
    assert (r.status, r.logistician) == (StockStatus.URGENT, Logistician.OLYA)


def test_group_a_goes_to_olya():
    r = run(make_product(group="A"), stock(1000))
    assert (r.status, r.logistician) == (StockStatus.ORDER_NOW, Logistician.OLYA)


def test_b_group_with_enough_stock_goes_to_valeriy_and_uses_his_lead_time():
    r = run(make_product(), stock(1200))  # к приходу через 90 дн.: 1200 − 900 = 300 ≥ 0
    assert (r.status, r.logistician) == (StockStatus.ORDER_NOW, Logistician.VALERIY)
    assert r.order_places == r.order_places_valeriy  # заказ посчитан под срок Валерия, а не Оли


def test_valeriy_would_go_negative_falls_back_to_olya():
    r = run(make_product(), stock(800))  # 800 − 900 < 0
    assert (r.status, r.logistician) == (StockStatus.ORDER_NOW, Logistician.OLYA)


def test_hard_mode_constraint_wins_over_routing():
    r = run(make_product(mode=PurchaseMode.ONLY_OLYA), stock(1200))
    assert r.logistician is Logistician.OLYA
    r = run(make_product(mode=PurchaseMode.ONLY_VALERIY), stock(1200))
    assert r.logistician is Logistician.VALERIY and r.lead_days == 90


def test_no_order_no_channel():
    r = run(make_product(), stock(100000))
    assert r.logistician is None and r.order_places == 0 and r.order_qty == 0


def test_do_not_buy_with_low_cover_raises_alert_but_no_order():
    r = run(make_product(mode=PurchaseMode.DO_NOT_BUY), stock(100))
    assert r.status is StockStatus.MANUAL_ONLY and r.order_places == 0
    assert any("меньше срока" in a for a in r.alerts)


def test_unposted_arrival_counts_toward_stock():
    assert run(make_product(), stock(100, unposted=2000)).status is not StockStatus.URGENT


def test_missing_pack_size_is_flagged_not_crashing():
    r = run(make_product(pack=0.0), stock(100))
    assert r.order_places == 0 and any("фасовк" in a for a in r.alerts)
