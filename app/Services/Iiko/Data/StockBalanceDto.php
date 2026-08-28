<?php

namespace App\Services\Iiko\Data;

use DateTimeInterface;

/**
 * Остаток и транзит по позиции номенклатуры на дату снапшота.
 */
final readonly class StockBalanceDto
{
    public function __construct(
        public string $productIikoId,
        public DateTimeInterface $snapshotDate,
        public float $stockCurrent,
        public float $stockInTransit = 0.0,
    ) {}
}
