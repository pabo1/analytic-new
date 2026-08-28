<?php

namespace App\Services\Iiko\Contracts;

use App\Services\Iiko\Data\ConsumptionPeriodDto;
use App\Services\Iiko\Data\NomenclatureItemDto;
use App\Services\Iiko\Data\StockBalanceDto;

/**
 * Источник данных iiko, не привязанный к конкретному продукту (Cloud / RMS / Biz).
 *
 * Какой именно API даст доступ к номенклатуре, остаткам и расходу — определится
 * позже (см. заметку в config/iiko.php). Реализация подключается через
 * IIKO_DRIVER и биндинг в AppServiceProvider — остальной код модуля (sync-команда,
 * расчётный слой) от конкретного драйвера не зависит.
 */
interface IikoDataSourceInterface
{
    /**
     * @return iterable<NomenclatureItemDto>
     */
    public function fetchNomenclature(): iterable;

    /**
     * @return iterable<StockBalanceDto>
     */
    public function fetchStockBalances(): iterable;

    /**
     * @return iterable<ConsumptionPeriodDto>
     */
    public function fetchConsumptionPeriods(): iterable;
}
