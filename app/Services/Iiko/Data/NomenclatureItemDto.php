<?php

namespace App\Services\Iiko\Data;

/**
 * Позиция номенклатуры из источника данных iiko.
 */
final readonly class NomenclatureItemDto
{
    public function __construct(
        public string $iikoId,
        public string $name,
        public ?string $article = null,
        public ?string $unit = null,
    ) {}
}
