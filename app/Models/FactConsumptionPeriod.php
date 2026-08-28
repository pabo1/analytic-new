<?php

namespace App\Models;

use App\Enums\ConsumptionPeriodType;
use Database\Factories\FactConsumptionPeriodFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactConsumptionPeriod extends Model
{
    /** @use HasFactory<FactConsumptionPeriodFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'period_type',
        'period_start',
        'period_end',
        'avg_daily_qty',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_type' => ConsumptionPeriodType::class,
            'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d',
            'avg_daily_qty' => 'decimal:3',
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
