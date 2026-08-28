<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Settings\Index;
use App\Models\SysSetting;
use Database\Seeders\SysSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SysSettingSeeder::class);
    }

    public function test_it_renders_settings_grouped_by_section(): void
    {
        Livewire::test(Index::class)
            ->assertSee('ABC-анализ и целевые запасы')
            ->assertSee('Матрица логистики и горизонты планирования')
            ->assertSee('Сценарии расчёта расхода')
            ->assertSee('Логист 1 (Оля), срок доставки, дней');
    }

    public function test_it_saves_updated_values(): void
    {
        $setting = SysSetting::where('key', 'seasonal_factor')->firstOrFail();

        Livewire::test(Index::class)
            ->set("values.{$setting->id}", '1.25')
            ->call('save')
            ->assertSet('saved', true);

        $this->assertSame('1.25', $setting->fresh()->value);
    }

    public function test_it_rejects_non_numeric_value_for_integer_setting(): void
    {
        $setting = SysSetting::where('key', 'horizon_prepare_order_days')->firstOrFail();

        Livewire::test(Index::class)
            ->set("values.{$setting->id}", 'not-a-number')
            ->call('save')
            ->assertHasErrors(["values.{$setting->id}"]);

        $this->assertSame('14', $setting->fresh()->value);
    }
}
