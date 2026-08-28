<?php

namespace App\Models;

use Database\Factories\SysSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SysSetting extends Model
{
    /** @use HasFactory<SysSettingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
    ];

    /**
     * Получить типизированное значение настройки по ключу.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        /** @var array<string, array{value: string, type: string}> $settings */
        $settings = Cache::rememberForever(
            'sys_settings',
            fn () => static::query()
                ->get(['key', 'value', 'type'])
                ->mapWithKeys(fn ($row) => [$row->key => ['value' => $row->value, 'type' => $row->type]])
                ->toArray()
        );

        if (! array_key_exists($key, $settings)) {
            return $default;
        }

        $value = $settings[$key]['value'];
        $type = $settings[$key]['type'];

        return match ($type) {
            'integer' => (int) $value,
            'float' => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => $value,
        };
    }

    /**
     * Создать/обновить значение настройки и сбросить кэш.
     */
    public static function set(string $key, mixed $value): void
    {
        static::where('key', $key)->update(['value' => (string) $value]);

        Cache::forget('sys_settings');
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('sys_settings'));
        static::deleted(fn () => Cache::forget('sys_settings'));
    }
}
