"""Конфигурация подключения к БД — читает те же переменные окружения, что и
Laravel-приложение (.env: DB_CONNECTION=pgsql, DB_HOST, DB_PORT, DB_DATABASE,
DB_USERNAME, DB_PASSWORD), либо единый DATABASE_URL, если он задан явно.
"""

from __future__ import annotations

import os


def database_dsn() -> str:
    url = os.environ.get("DATABASE_URL")
    if url:
        return url

    host = os.environ.get("DB_HOST", "127.0.0.1")
    port = os.environ.get("DB_PORT", "5432")
    name = os.environ.get("DB_DATABASE", "laravel")
    user = os.environ.get("DB_USERNAME", "postgres")
    password = os.environ.get("DB_PASSWORD", "")

    return f"host={host} port={port} dbname={name} user={user} password={password}"
