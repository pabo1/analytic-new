<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// п.5.2 ТЗ: ежедневная выгрузка из iiko. Само расписание не используется
// (ничего не вызывает schedule:run) - реальный планировщик см. bin/run-pipeline.sh
// + systemd user timer (iiko-pipeline.timer, вне репозитория).
Schedule::command('iiko:sync')->dailyAt('05:00')->withoutOverlapping();

// Расчёт (бывший forecast:calculate) теперь только в Python - см.
// python-forecast-service/README.md. PHP-версия удалена после проверки
// идентичности вывода на демо-данных (нет реальных данных клиента ещё).
