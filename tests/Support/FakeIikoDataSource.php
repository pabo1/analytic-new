<?php

namespace Tests\Support;

use App\Services\Iiko\Contracts\IikoDataSourceInterface;
use App\Services\Iiko\Data\ConsumptionPeriodDto;
use App\Services\Iiko\Data\NomenclatureItemDto;
use App\Services\Iiko\Data\StockBalanceDto;

/**
 * Тестовый двойник источника данных iiko — отдаёт заранее заданные наборы DTO.
 */
class FakeIikoDataSource implements IikoDataSourceInterface
{
    /** @var list<NomenclatureItemDto> */
    private array $nomenclature = [];

    /** @var list<StockBalanceDto> */
    private array $stockBalances = [];

    /** @var list<ConsumptionPeriodDto> */
    private array $consumptionPeriods = [];

    public function withNomenclature(NomenclatureItemDto ...$items): static
    {
        $this->nomenclature = $items;

        return $this;
    }

    public function withStockBalances(StockBalanceDto ...$balances): static
    {
        $this->stockBalances = $balances;

        return $this;
    }

    public function withConsumptionPeriods(ConsumptionPeriodDto ...$periods): static
    {
        $this->consumptionPeriods = $periods;

        return $this;
    }

    public function fetchNomenclature(): iterable
    {
        return $this->nomenclature;
    }

    public function fetchStockBalances(): iterable
    {
        return $this->stockBalances;
    }

    public function fetchConsumptionPeriods(): iterable
    {
        return $this->consumptionPeriods;
    }
}
