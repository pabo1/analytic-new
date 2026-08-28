<?php

namespace App\Enums;

/**
 * Периоды для расчёта дневного расхода (п.2.3 ТЗ): текущий и последний полный месяц.
 */
enum ConsumptionPeriodType: string
{
    case Current = 'current';
    case LastMonth = 'last_month';
}
