<?php

namespace App\Providers;

use App\Services\Iiko\Contracts\IikoDataSourceInterface;
use App\Services\Iiko\NullIikoDataSource;
use App\Services\Nlq\Contracts\NlqProviderInterface;
use App\Services\Nlq\GrokNlqProvider;
use App\Services\Nlq\NullNlqProvider;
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

        $this->app->bind(NlqProviderInterface::class, function () {
            return match (config('nlq.driver')) {
                'grok' => new GrokNlqProvider(
                    baseUrl: config('nlq.grok.base_url'),
                    apiKey: config('nlq.grok.api_key'),
                    model: config('nlq.grok.model'),
                ),
                // 'claude', 'gemini' — подключить, когда выделят бюджет (см. config/nlq.php).
                default => new NullNlqProvider,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
