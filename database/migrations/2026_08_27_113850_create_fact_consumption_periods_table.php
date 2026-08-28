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
        Schema::create('fact_consumption_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('dim_products')->cascadeOnDelete();
            $table->string('period_type'); // current | last_month (App\Enums\ConsumptionPeriodType)
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('avg_daily_qty', 12, 3)->default(0); // средний дневной расход за период
            $table->timestamps();

            $table->unique(['product_id', 'period_type', 'period_end']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_consumption_periods');
    }
};
