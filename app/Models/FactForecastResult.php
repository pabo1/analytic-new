<?php

namespace App\Models;

use App\Enums\Logistician;
use App\Enums\ScenarioType;
use App\Enums\StockStatus;
use Database\Factories\FactForecastResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactForecastResult extends Model
{
    /** @use HasFactory<FactForecastResultFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'calculated_at',
        'scenario',
        'd_final',
        'days_of_supply',
        'target_stock_days',
        'status',
        'logistician',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'calculated_at' => 'date:Y-m-d',
            'scenario' => ScenarioType::class,
            'd_final' => 'decimal:4',
            'days_of_supply' => 'decimal:2',
            'target_stock_days' => 'integer',
            'status' => StockStatus::class,
            'logistician' => Logistician::class,
        ];
    }

    /**
     * @return BelongsTo<DimProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(DimProduct::class, 'product_id');
    }
}
