<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fact_forecast_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('dim_products')->cascadeOnDelete();
            $table->date('calculated_at'); // дата запуска расчёта (витрина/дашборд сводки)
            $table->string('scenario')->nullable(); // сценарий, по которому считали (App\Enums\ScenarioType)
            $table->decimal('d_final', 12, 4)->nullable(); // D_final
            $table->decimal('days_of_supply', 12, 2)->nullable(); // Days_of_Supply
            $table->unsignedSmallInteger('target_stock_days')->nullable(); // Target_Stock_Days
            $table->string('status'); // App\Enums\StockStatus
            $table->string('logistician')->nullable(); // App\Enums\Logistician, только для СРОЧНО/ЗАКАЗАТЬ СЕЙЧАС
            $table->timestamps();

            $table->unique(['product_id', 'calculated_at']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_forecast_results');
    }
};
