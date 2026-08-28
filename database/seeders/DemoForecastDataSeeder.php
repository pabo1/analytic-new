<?php

namespace Database\Seeders;

use App\Models\DimProduct;
use Illuminate\Database\Seeder;

/**
 * Демо-номенклатура с остатками и расходом для проверки расчётного слоя
 * без реальной выгрузки iikoCloud API. Активный сценарий — «Безопасный»
 * (см. SysSettingSeeder), поэтому D_final = max(current, last_month) × 1.10.
 * При avg_daily_qty = 5 в обоих периодах D_final = 5.5 — числа ниже подобраны
 * под эту константу, чтобы каждая позиция попала в свой статус (п.3.2 ТЗ).
 */
class DemoForecastDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->makeProduct('Rattan pepper', 'A', stockCurrent: 40, stockInTransit: 10, avgDailyQty: 5);
        // Days_of_Supply ≈ 9.1 ≤ 62 → СРОЧНО → Оля.

        $this->makeProduct('Соус терияки', 'C', stockCurrent: 50, stockInTransit: 0, avgDailyQty: 5);
        // Days_of_Supply ≈ 9.1 ≤ 62 → СРОЧНО (даже не группа A) → Оля.

        $this->makeProduct('Мука пшеничная', 'B', stockCurrent: 380, stockInTransit: 20, avgDailyQty: 5);
        // Days_of_Supply ≈ 72.7 → ЗАКАЗАТЬ СЕЙЧАС → Оля (не хватит на срок Валерия).

        $this->makeProduct('Масло растительное', 'B', stockCurrent: 530, stockInTransit: 0, avgDailyQty: 5);
        // Days_of_Supply ≈ 96.4 ≥ target группы B (75) → МОЖНО ПОДОЖДАТЬ (Target_Stock_Days
        // приоритетнее сроков логистов, п.3.2 ТЗ), маршрутизация не запускается.

        $this->makeProduct('Оливковое масло (импорт)', null, stockCurrent: 530, stockInTransit: 0, avgDailyQty: 5);
        // Без ABC-группы (target_stock_days = null) статус определяется только сроками
        // логистов: 90 < 96.4 ≤ 104 → ПОДГОТОВИТЬ → Валерий (буфера хватает на его срок).
        // Для групп A/B/C эта ветка недостижима при дефолтных target'ах — см. комментарий
        // в ForecastCalculationService::resolveStatus.

        $this->makeProduct('Соль', 'C', stockCurrent: 1000, stockInTransit: 0, avgDailyQty: 5);
        // Days_of_Supply ≈ 181.8 → МОЖНО ПОДОЖДАТЬ, маршрутизация не запускается.

        DimProduct::factory()->groupB()->create(['name' => 'Новая позиция без статистики']);
        // Нет остатков/расхода → РУЧНОЙ КОНТРОЛЬ.

        DimProduct::factory()->groupC()->manualOnly()->create(['name' => 'Декоративная посыпка (не закупается)']);
        // MANUAL_ONLY → НЕ ЗАКУПАТЬ.
    }

    private function makeProduct(
        string $name,
        ?string $abcGroup,
        float $stockCurrent,
        float $stockInTransit,
        float $avgDailyQty,
    ): void {
        $product = DimProduct::factory()->create([
            'name' => $name,
            'abc_group' => $abcGroup,
        ]);

        $product->stockBalances()->create([
            'snapshot_date' => now()->toDateString(),
            'stock_current' => $stockCurrent,
            'stock_in_transit' => $stockInTransit,
        ]);

        $product->consumptionPeriods()->create([
            'period_type' => 'current',
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
            'avg_daily_qty' => $avgDailyQty,
        ]);

        $product->consumptionPeriods()->create([
            'period_type' => 'last_month',
            'period_start' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'period_end' => now()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            'avg_daily_qty' => $avgDailyQty,
        ]);
    }
}
