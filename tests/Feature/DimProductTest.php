<?php

namespace Tests\Feature;

use App\Models\DimProduct;
use App\Models\SysSetting;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DimProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_target_stock_days_matches_abc_group_setting(): void
    {
        SysSetting::factory()->create(['key' => 'abc_target_days_a', 'value' => '90', 'type' => 'integer']);
        SysSetting::factory()->create(['key' => 'abc_target_days_b', 'value' => '75', 'type' => 'integer']);
        SysSetting::factory()->create(['key' => 'abc_target_days_c', 'value' => '60', 'type' => 'integer']);

        $this->assertSame(90, DimProduct::factory()->groupA()->create()->targetStockDays());
        $this->assertSame(75, DimProduct::factory()->groupB()->create()->targetStockDays());
        $this->assertSame(60, DimProduct::factory()->groupC()->create()->targetStockDays());
    }

    public function test_target_stock_days_is_null_without_abc_group(): void
    {
        $product = DimProduct::factory()->create(['abc_group' => null]);

        $this->assertNull($product->targetStockDays());
    }

    public function test_manual_only_flag_defaults_to_false(): void
    {
        $product = DimProduct::factory()->create();

        $this->assertFalse($product->is_manual_only);
    }

    public function test_iiko_id_is_unique(): void
    {
        $product = DimProduct::factory()->create();

        $this->expectException(QueryException::class);

        DimProduct::factory()->create(['iiko_id' => $product->iiko_id]);
    }
}
