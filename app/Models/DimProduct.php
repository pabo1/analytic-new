<?php

namespace App\Models;

use Database\Factories\DimProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DimProduct extends Model
{
    /** @use HasFactory<DimProductFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'iiko_id',
        'name',
        'article',
        'unit',
        'abc_group',
        'is_manual_only',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_manual_only' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Целевой запас в днях для ABC-группы позиции (п.2.1 ТЗ).
     */
    public function targetStockDays(): ?int
    {
        return match ($this->abc_group) {
            'A' => SysSetting::get('abc_target_days_a', 90),
            'B' => SysSetting::get('abc_target_days_b', 75),
            'C' => SysSetting::get('abc_target_days_c', 60),
            default => null,
        };
    }

    /**
     * @return HasMany<FactStockBalance, $this>
     */
    public function stockBalances(): HasMany
    {
        return $this->hasMany(FactStockBalance::class, 'product_id');
    }

    /**
     * @return HasMany<FactConsumptionPeriod, $this>
     */
    public function consumptionPeriods(): HasMany
    {
        return $this->hasMany(FactConsumptionPeriod::class, 'product_id');
    }

    /**
     * @return HasMany<FactForecastResult, $this>
     */
    public function forecastResults(): HasMany
    {
        return $this->hasMany(FactForecastResult::class, 'product_id');
    }
}
