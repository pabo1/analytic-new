# python-forecast-service

Вычислительный слой модуля автозаказа (п.5.3 ТЗ) — расчёт `D_final`, `Days_of_Supply`,
статуса позиции и распределения по логистам. Раньше эта логика жила в Laravel
(`app/Services/Forecast/*`, команда `forecast:calculate`); здесь — 1:1 порт на Python,
как и требует план реализации в ТЗ.

## Как это встраивается в существующий проект

Ничего в основном Laravel-приложении не меняется на уровне БД — сервис читает и пишет
в ту же Postgres DWH через существующие таблицы:

1. **Laravel** (`php artisan iiko:sync`) — тянет номенклатуру/остатки/расход из iiko и
   пишет `dim_products`, `fact_stock_balances`, `fact_consumption_periods`. Также отдаёт
   дашборд/настройки (Livewire) и NLQ.
2. **Этот сервис** (`python -m forecast.main`) — читает `sys_settings` + те же три
   таблицы, считает прогноз и пишет `fact_forecast_results`. Ничего в iiko не пишет
   (он туда вообще не ходит) и ничего не пишет в таблицы, которые населяет sync.

Порядок запуска: сначала `iiko:sync`, затем этот сервис — двумя отдельными cron-джобами
(как и описано в ТЗ как "два слоя"), а не через прямой вызов одного из другого.

## Важно: что делать со старым PHP-кодом

После того как этот сервис пройдёт проверку на реальных данных клиента, старые
`app/Services/Forecast/ForecastCalculationService.php`,
`app/Services/Forecast/LogisticsRouterService.php`, команду
`app/Console/Commands/CalculateForecastCommand.php` и их тесты стоит удалить —
иначе в проекте останется два места с одной и той же бизнес-логикой, которые рано
или поздно разойдутся между собой. До удаления Laravel-версия работает как раньше;
это не breaking-change.

## Запуск

```bash
cp .env.example .env   # заполнить DB_* тем же, что и в .env Laravel-приложения
pip install -r requirements.txt
python -m forecast.main
```

## Тесты

```bash
pip install -r requirements-dev.txt
pytest
```

`tests/test_calculator.py` и `tests/test_logistics.py` — те же кейсы с теми же
числами, что и в `tests/Feature/ForecastCalculationServiceTest.php` /
`tests/Feature/LogisticsRouterServiceTest.php` на стороне Laravel, специально для
того, чтобы можно было доказать поведенческую идентичность обеих версий.

## Docker

```bash
docker build -t forecast-service .
docker run --rm --env-file .env forecast-service
```

Планирование — задачей cron на хосте/в оркестраторе (`docker run ...` раз в день,
после `iiko:sync`), не долгоживущим процессом внутри контейнера.

## Структура

```
forecast/
  enums.py        — ScenarioType, StockStatus, Logistician, ConsumptionPeriodType
  models.py        — Product, StockBalance, ConsumptionPeriod, ForecastResult
  settings.py       — типизированный доступ к sys_settings (аналог SysSetting::get())
  logistician.py    — срок доставки логиста (общий для calculator.py и logistics.py)
  calculator.py      — ForecastCalculationService: D_final, Days_of_Supply, статус
  logistics.py        — LogisticsRouterService: распределение по логистам
  repository.py        — чтение/запись в Postgres
  config.py             — DSN из тех же DB_*/DATABASE_URL, что и Laravel
  main.py                — точка входа (аналог `php artisan forecast:calculate`)
tests/
  test_calculator.py
  test_logistics.py
```
