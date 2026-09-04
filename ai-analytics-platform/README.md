# AI-Аналитика — Этап 1-3 + Core API (PoC)

Слои платформы «AI-Аналитика» (аналог MS Fabric) из ТЗ: Data Lake, OLAP,
семантический слой, AI-агент (n8n + облачный Gemini — без локального LLM,
машина под него не рассчитана) и Core API (Laravel, в проекте `analytic-new`).
Data-слои — отдельный проект от `analytic-new` (iiko-автозаказ), связь только
через разовый экспорт демо-данных (см. ниже); Core API и n8n связаны сетью
напрямую (см. ниже) - это уже реальный сервисный вызов, а не батч.

## Слои

| Слой | Технология | Порт |
|---|---|---|
| Data Lake | MinIO (S3, бакет `lakehouse`) | 9000 (API), 9001 (консоль) |
| OLAP | ClickHouse, читает Parquet из MinIO через `S3()` | 8123 (HTTP), 9002 (native) |
| Семантический слой | Cube.dev | 4000 (REST API + Playground) |
| AI-оркестрация | n8n (workflow `AI Analytics Agent`, вебхук `/webhook/ask`) + Gemini API | 5678 |
| Фронтенд | Nuxt 3 + Vue + Tailwind + ECharts, чат-интерфейс | 8090 (`/ai-analytics/`, за nginx analytic-new — см. ниже) |

## Запуск

```bash
docker compose up -d
./scripts/export_forecast_to_lake.sh   # разово (и после каждого forecast:calculate в analytic-new)
```

Playground Cube: http://localhost:4000 — там же строится тестовый запрос
(`forecast_results.count` по `forecast_results.status`) без единой строчки SQL.

Консоль MinIO: http://localhost:9001 (креды — `.env`).

## AI-агент (n8n)

```bash
curl -X POST http://localhost:5678/webhook/ask \
  -H "Content-Type: application/json" \
  -d '{"question": "Сколько позиций в каждом статусе?"}'
```

Поток (п.4 ТЗ, шаги 4-6): n8n тянет схему метрик из Cube `/meta` **динамически**
(не хардкод) → системный промпт с этой схемой → Gemini обязан ответить строго
JSON (`comment`, `cube_query`, `visualization`) → n8n валидирует структуру →
шлёт `cube_query` в Cube `/load` → возвращает готовый payload с данными.

Промпт также передаёт словарь допустимых значений строковых измерений
(`status`, `logistician`, `abc_group` → App\Enums\StockStatus/Logistician на
стороне analytic-new) - без него Gemini иногда фильтровал по русской метке
вопроса ("СРОЧНО") вместо реального значения в БД ("urgent"), и `data`
приходил пустым.

Workflow лежит в `n8n/workflows/ai-analytics-agent.json`, импортируется:
```bash
docker exec ai-analytics-platform-n8n-1 n8n import:workflow --input=/workflows/ai-analytics-agent.json
docker exec ai-analytics-platform-n8n-1 n8n publish:workflow --id=ai-analytics-agent-1
docker compose restart n8n   # обязательно - активация требует рестарта
```

## Фронтенд (Nuxt 3)

http://localhost:8090/ai-analytics/ — чат: prompt box, skeleton-заглушка на
время ответа, динамический рендер таблицы/ECharts (`bar`/`pie`) под
комментарием агента, история подгружается при открытии страницы.

Свой порт (3000) наружу не публикуется — `analytic-new/webserver` (nginx)
проксирует `/ai-analytics/*` на `frontend:3000` по имени сервиса внутри сети
`ai_analytics_internal` (см. `analytic-new/docker/nginx.conf`). Один порт на
весь продукт, а не два. `nuxt.config.ts` → `app.baseURL: '/ai-analytics/'`
обязателен для этого — иначе Nuxt сгенерирует ссылки на ассеты от корня.

Ходит не в n8n напрямую и не через свой серверный роут, а **прямо из
браузера** в Core API (`/api/ai/*`, тот же ориджин — CORS не нужен) с
cookie-сессией (Sanctum SPA, см. `composables/useLaravelAuth.ts`) - без
сессии Laravel отдаёт 401/419, фронт редиректит на `/login`.

## Авторизация

Вход только по логину/паролю + обязательному TOTP (Laravel Fortify,
`analytic-new`) - без подтверждённой двухфакторки дальше `/two-factor-setup`
не пускает ни дашборд iiko, ни `/api/ai/*` (общий middleware `auth` +
`two-factor-enabled`). Один admin-аккаунт через сидер (`UserSeeder`),
публичной регистрации нет. Подробности и грабли (storage-права,
`$slot` vs `@yield`, statefulApi()) - в истории коммитов `analytic-new`.

## Core API (Laravel, в analytic-new)

`app/Http/Controllers/Api/AiAgentController.php` + `app/Services/AiAnalytics/`:
принимает вопрос, сохраняет обе стороны диалога в `ai_chat_messages`
(п.2 ТЗ: "история чатов", теперь на `user_id`, не анонимный UUID),
маршрутизирует в n8n через `N8nAgentClient`, саму логику агента (Cube-запрос,
вызов LLM) не дублирует.

Сеть: `app` и `webserver` (analytic-new) присоединены ко второй сети
`ai_analytics_internal` (внешняя, `external: true` в `analytic-new/docker-compose.yml`)
- `app` зовёт `n8n` по имени сервиса, `frontend` зовёт `webserver` по имени
сервиса. Это осознанно **другой** тип связи, чем экспорт в лейкхаус: там
специально нет сети между проектами (батч через `docker exec`), здесь -
именно прямой сервисный вызов, как и описано в ТЗ (Core API -> n8n).

## Откуда данные

`scripts/export_forecast_to_lake.sh` тянет `fact_forecast_results` из Postgres
проекта `analytic-new` (`docker exec` в его контейнер, БЕЗ сетевого коннекта
между проектами), кладёт как Parquet в MinIO, пересоздаёт внешнюю
ClickHouse-таблицу `analytics.forecast_results` поверх него (`ENGINE = S3(...)`,
п.3.1 ТЗ — «внешние таблицы»).

## Модель Cube

`cube/model/cubes/forecast_results.yml` — те же измерения (`status`,
`abc_group`, `logistician`), что и в whitelist NLQ-инструмента `analytic-new`
(`app/Services/Nlq/AbstractToolCallingNlqProvider`) — те же данные, другой слой.

## Что сознательно не сделано

- Публичный домен / Traefik / Nginx reverse proxy — только локальные порты
  (важно: `SANCTUM_STATEFUL_DOMAINS`/`AI_ANALYTICS_CORS_ORIGINS` в
  `analytic-new/.env` жёстко перечисляют текущие хосты — при переезде на
  домен их нужно будет дополнить)
- Локальный/open-source LLM — используется облачный Gemini (тот же ключ, что
  и в NLQ-прототипе `analytic-new`)
- Несколько пользователей / роли — сейчас один admin-аккаунт

