"""Аналог App\\Models\\SysSetting::get() — типизированный доступ к sys_settings.

На стороне Laravel типизация (integer/float/boolean/string) хранится в колонке
`type` и приводится на лету при каждом SysSetting::get(). Здесь она приводится
один раз при загрузке (весь прогон python-сервиса — это один "запрос", отдельный
слой кэша не нужен).
"""

from __future__ import annotations

from typing import Any


def _cast(value: str, type_: str) -> Any:
    if type_ == "integer":
        return int(value)
    if type_ == "float":
        return float(value)
    if type_ == "boolean":
        return value.strip().lower() in ("1", "true", "on", "yes")
    return value


class Settings:
    """Обёртка над строками sys_settings (key, value, type) с типизированным .get()."""

    def __init__(self, rows: list[tuple[str, str, str]]):
        self._values: dict[str, Any] = {key: _cast(value, type_) for key, value, type_ in rows}

    def get(self, key: str, default: Any = None) -> Any:
        return self._values.get(key, default)
