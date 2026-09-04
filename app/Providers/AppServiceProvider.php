<?php

namespace App\Providers;

use App\Services\Iiko\Contracts\IikoDataSourceInterface;
use App\Services\Iiko\NullIikoDataSource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(IikoDataSourceInterface::class, function () {
            return match (config('iiko.driver')) {
                // 'cloud', 'rms', 'biz' — подключить конкретную реализацию, когда
                // определится доступный API (см. config/iiko.php).
                default => new NullIikoDataSource,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Цвет прогресс-бара wire:navigate — в тон акцентному цвету интерфейса (indigo-600).
        config(['livewire.navigate.progress_bar_color' => '#4f46e5']);
    }
}
