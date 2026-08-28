<?php

namespace App\Models;

use Database\Factories\FactStockBalanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactStockBalance extends Model
{
    /** @use HasFactory<FactStockBalanceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'snapshot_date',
        'stock_current',
        'stock_in_transit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot_date' => 'date:Y-m-d',
            'stock_current' => 'decimal:3',
            'stock_in_transit' => 'decimal:3',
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
