<?php

namespace App\Enums;

use App\Models\SysSetting;

/**
 * Каналы доставки (п.2.2, п.4 ТЗ).
 */
enum Logistician: string
{
    case Olya = 'olya';
    case Valeriy = 'valeriy';

    public function label(): string
    {
        return match ($this) {
            self::Olya => SysSetting::get('logistician_1_name', 'Оля'),
            self::Valeriy => SysSetting::get('logistician_2_name', 'Валерий'),
        };
    }

    /**
     * Срок доставки логиста в днях.
     */
    public function deliveryDays(): int
    {
        return match ($this) {
            self::Olya => SysSetting::get('logistician_1_delivery_days', 62),
            self::Valeriy => SysSetting::get('logistician_2_delivery_days', 90),
        };
    }
}
