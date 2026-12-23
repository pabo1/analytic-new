"""Общие фабрики тестов: настройки движка и позиции."""

from __future__ import annotations

from datetime import date

from forecast.calculator import EngineSettings
from forecast.enums import PurchaseMode, ScenarioType
from forecast.models import BRANCHES, BranchConsumption, Product, StockBalance


def make_engine_settings(**over) -> EngineSettings:
    base = dict(
        current_days=3, scenario=ScenarioType.SAFE, prepare_horizon=14, delay_stress=14,
        peak_coef=1.0, season_coef=1.0, lead_olya=62, lead_valeriy=90, w_current=0.5, w_last=0.5,
        target_days={"A": 90, "B": 75, "C": 60},
        period_normal={(b, p): True for b in BRANCHES for p in ("m1", "m2")},
        period_days={(b, p): 31 for b in BRANCHES for p in ("m1", "m2")},
    )
    base.update(over)
    return EngineSettings(**base)


def make_product(*, group="B", mode=PurchaseMode.AUTO, pack=10.0, **kw) -> Product:
    return Product(id=1, iiko_id="x", abc_group=group, is_manual_only=False, is_active=True,
                   pack_size=pack, purchase_mode=mode, **kw)


def stock(current: float, transit: float = 0.0, unposted: float = 0.0) -> StockBalance:
    return StockBalance(stock_current=current, stock_in_transit=transit, snapshot_date=date(2026, 8, 3),
                        stock_unposted=unposted)


def consumption(current: float = 30.0) -> BranchConsumption:
    """Текущий расход на одной точке; при current_days=3 это current/3 в день."""
    return BranchConsumption({("istiklol", "current"): current})
