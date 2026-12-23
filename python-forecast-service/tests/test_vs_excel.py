"""Сверка с эталоном: значения, которые Excel посчитал в таблице закупок (кэш листа
«Данные и расчет»). Любое расхождение формулы и таблицы ломает этот тест."""

from __future__ import annotations

import json
import math
from datetime import date, timedelta
from pathlib import Path

from forecast.calculator import EngineSettings, ForecastCalculationService
from forecast.enums import PurchaseMode, ScenarioType, StockStatus
from forecast.logistics import LogisticsRouterService
from forecast.models import BRANCHES, BranchConsumption, Product, StockBalance

SNAP = json.loads((Path(__file__).parent / "fixtures" / "xlsm_snapshot.json").read_text(encoding="utf-8"))
EXCEL_EPOCH = date(1899, 12, 30)

MODES = {"Только Оля": PurchaseMode.ONLY_OLYA, "Только Валерий": PurchaseMode.ONLY_VALERIY,
         "Не закупать": PurchaseMode.DO_NOT_BUY, "Не считать": PurchaseMode.NOT_COUNTED,
         "Ручной расчёт": PurchaseMode.MANUAL_CALC, "Новый товар": PurchaseMode.NEW_ITEM}
STATUSES = {"СРОЧНО": StockStatus.URGENT, "ЗАКАЗАТЬ СЕЙЧАС": StockStatus.ORDER_NOW,
            "ПОДГОТОВИТЬ": StockStatus.PREPARE, "МОЖНО ПОДОЖДАТЬ": StockStatus.CAN_WAIT,
            "РУЧНОЙ КОНТРОЛЬ": StockStatus.MANUAL_REVIEW, "НЕ ЗАКУПАТЬ": StockStatus.MANUAL_ONLY,
            "НЕТ РАСХОДА": StockStatus.NO_CONSUMPTION}
SCENARIOS = {"Минимальный": ScenarioType.MINIMAL, "Базовый": ScenarioType.BASE,
             "Безопасный": ScenarioType.SAFE, "Стресс": ScenarioType.STRESS}
BR = {"Истиклол": "istiklol", "Сити": "siti", "Заводская": "zavodskaya"}
NORMAL = ("Обычный", "Смешанный: открытие / акция")


def engine_settings() -> EngineSettings:
    g = SNAP["settings"].get
    order = [(b, p) for p in ("m1", "m2") for b in BRANCHES]  # B39..B44 / B45..B50
    return EngineSettings(
        current_days=g("B7"), scenario=SCENARIOS[g("B8")], prepare_horizon=g("B9"), delay_stress=g("B10"),
        peak_coef=g("B11"), season_coef=g("B12"), lead_olya=g("B13"), lead_valeriy=g("B14"),
        w_current=g("B15"), w_last=g("B16"), target_days={"A": g("B18"), "B": g("B19"), "C": g("B20")},
        period_normal={k: g(f"B{39 + i}") in NORMAL for i, k in enumerate(order)},
        period_days={k: g(f"B{45 + i}") for i, k in enumerate(order)},
    )


def build(row):
    v = row.get
    cons = {}
    for col, branch, period in (("J", "istiklol", "current"), ("K", "siti", "current"), ("L", "zavodskaya", "current"),
                                ("AO", "istiklol", "m1"), ("AP", "istiklol", "m2"), ("AQ", "siti", "m1"),
                                ("AR", "siti", "m2"), ("AS", "zavodskaya", "m1"), ("AT", "zavodskaya", "m2")):
        if v(col):
            cons[(branch, period)] = float(v(col))
    product = Product(
        id=row["_row"], iiko_id=str(row["A"]), abc_group=(v("T") or "")[:1] if v("T", "")[:1] in "ABC" else None,
        is_manual_only=False, is_active=True, pack_size=float(v("F")),
        purchase_mode=MODES.get(v("S", ""), PurchaseMode.AUTO),
        manual_forecast=float(v("Q")) if v("Q") not in (None, "") else None,
        current_days_override=int(v("N")) if v("N") not in (None, "") else None,
    )
    stock = StockBalance(stock_current=float(v("G") or 0), stock_in_transit=float(v("I") or 0),
                         snapshot_date=EXCEL_EPOCH + timedelta(days=int(SNAP["settings"]["B4"])),
                         stock_unposted=float(v("H") or 0))
    return product, stock, BranchConsumption(cons)


def close(a, b):
    return math.isclose(float(a), float(b), rel_tol=1e-6, abs_tol=1e-6)


def test_every_row_matches_excel():
    es = engine_settings()
    calc, router = ForecastCalculationService(es), LogisticsRouterService(es)
    bad = []
    for row in SNAP["rows"]:
        product, stock, cons = build(row)
        r = calc.calculate(product, stock, cons, stock.snapshot_date)
        router.assign(product, r)
        name = row["B"]
        if r.status is not STATUSES[row["AJ"]]:
            bad.append((name, "status", r.status.value, row["AJ"]))
        pairs = [("X", r.stock_total), ("AA", r.base_rate), ("AB", r.safe_rate), ("AC", r.d_final),
                 ("AD", r.days_of_supply), ("AE", r.lead_days), ("AH", r.stock_at_arrival),
                 ("AI", r.stock_at_delay), ("AK", r.order_places), ("AL", r.order_qty),
                 ("AV", r.order_places_olya), ("AZ", r.order_places_valeriy)]
        for col, got in pairs:
            exp = row.get(col)
            if exp in (None, ""):
                if col in ("AD",) and got is not None:
                    bad.append((name, col, got, None))
            elif got is None or not close(exp, got):
                bad.append((name, col, got, exp))
        if row.get("AG") not in (None, ""):
            exp_date = EXCEL_EPOCH + timedelta(days=int(row["AG"]))
            if r.decision_date != exp_date:
                bad.append((name, "AG", r.decision_date, exp_date))
    assert not bad, f"{len(bad)} расхождений: {bad[:5]}"
    assert len(SNAP["rows"]) == 39
