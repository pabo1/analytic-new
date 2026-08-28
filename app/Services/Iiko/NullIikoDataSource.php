<?php

namespace App\Services\Iiko;

use App\Services\Iiko\Contracts\IikoDataSourceInterface;

/**
 * Заглушка по умолчанию (IIKO_DRIVER=null): явно падает с понятной ошибкой,
 * а не молча синхронизирует ноль позиций. Используется, пока не выбран
 * реальный источник данных (iikoCloud / iikoServer RMS / iikoBiz).
 */
class NullIikoDataSource implements IikoDataSourceInterface
{
    public function fetchNomenclature(): iterable
    {
        throw IikoNotConfiguredException::make();
    }

    public function fetchStockBalances(): iterable
    {
        throw IikoNotConfiguredException::make();
    }

    public function fetchConsumptionPeriods(): iterable
    {
        throw IikoNotConfiguredException::make();
    }
}
