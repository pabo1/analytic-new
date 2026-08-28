<?php

namespace App\Enums;

/**
 * Глобальные сценарии расчёта расхода (п.2.3 ТЗ).
 */
enum ScenarioType: string
{
    case Minimal = 'minimal';
    case Base = 'base';
    case Safe = 'safe';
    case Stress = 'stress';

    public function label(): string
    {
        return match ($this) {
            self::Minimal => 'Минимальный',
            self::Base => 'Базовый',
            self::Safe => 'Безопасный',
            self::Stress => 'Стресс',
        };
    }
}
