<?php

namespace App\Services\Iiko\Data;

use App\Enums\ConsumptionPeriodType;
use DateTimeInterface;

/**
 * Средний дневной расход позиции за период (текущий / последний полный месяц).
 */
final readonly class ConsumptionPeriodDto
{
    public function __construct(
        public string $productIikoId,
        public ConsumptionPeriodType $periodType,
        public DateTimeInterface $periodStart,
        public DateTimeInterface $periodEnd,
        public float $avgDailyQty,
    ) {}
}
