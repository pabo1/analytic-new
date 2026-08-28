<?php

namespace Tests\Feature;

use App\Models\SysSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SysSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_casts_value_by_declared_type(): void
    {
        SysSetting::factory()->create(['key' => 'int_setting', 'value' => '42', 'type' => 'integer']);
        SysSetting::factory()->create(['key' => 'float_setting', 'value' => '1.15', 'type' => 'float']);
        SysSetting::factory()->create(['key' => 'bool_setting', 'value' => '1', 'type' => 'boolean']);
        SysSetting::factory()->create(['key' => 'string_setting', 'value' => 'safe', 'type' => 'string']);

        $this->assertSame(42, SysSetting::get('int_setting'));
        $this->assertSame(1.15, SysSetting::get('float_setting'));
        $this->assertTrue(SysSetting::get('bool_setting'));
        $this->assertSame('safe', SysSetting::get('string_setting'));
    }

    public function test_get_returns_default_when_key_missing(): void
    {
        $this->assertSame('fallback', SysSetting::get('missing_key', 'fallback'));
    }

    public function test_set_updates_value_and_invalidates_cache(): void
    {
        SysSetting::factory()->create(['key' => 'active_scenario', 'value' => 'safe', 'type' => 'string']);
        $this->assertSame('safe', SysSetting::get('active_scenario'));

        SysSetting::set('active_scenario', 'stress');

        $this->assertSame('stress', SysSetting::get('active_scenario'));
    }
}
