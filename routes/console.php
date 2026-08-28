<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// п.5.2, 5.3 ТЗ: ежедневная выгрузка из iiko и пересчёт прогноза/статусов.
Schedule::command('iiko:sync')->dailyAt('05:00')->withoutOverlapping();
Schedule::command('forecast:calculate')->dailyAt('05:30')->withoutOverlapping();
