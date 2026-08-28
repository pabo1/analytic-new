<?php

namespace App\Services\Iiko;

use RuntimeException;

class IikoNotConfiguredException extends RuntimeException
{
    public static function make(): self
    {
        return new self(
            'Источник данных iiko не настроен: не определено, какой API доступен '.
            '(iikoCloud, iikoServer RMS или iikoBiz). Задайте IIKO_DRIVER в .env и '.
            'реализуйте App\Services\Iiko\Contracts\IikoDataSourceInterface для выбранного API.'
        );
    }
}
