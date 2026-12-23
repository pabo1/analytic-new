<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Автозаказ v2 (логика из таблицы закупок): фасовка, режим закупки, ручной прогноз,
 * расход по точкам и расширенный результат расчёта. Только добавление колонок/таблиц —
 * существующие данные и столбцы не меняются.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dim_products', function (Blueprint $table) {
            $table->decimal('pack_size', 12, 3)->nullable()->after('unit'); // единиц в «месте» (коробке/упаковке)
            // auto | only_olya | only_valeriy | do_not_buy | not_counted | manual_calc | new_item
            $table->string('purchase_mode')->default('auto')->after('is_manual_only');
            $table->decimal('manual_forecast', 12, 4)->nullable()->after('purchase_mode'); // ручной прогноз / день
            $table->string('manual_forecast_reason')->nullable()->after('manual_forecast');
            $table->unsignedSmallInteger('current_days_override')->nullable()->after('manual_forecast_reason');
            $table->string('name_cn')->nullable()->after('name'); // название в инвойсе / у поставщика
            $table->string('note')->nullable()->after('is_active');
        });

        Schema::table('fact_stock_balances', function (Blueprint $table) {
            $table->decimal('stock_unposted', 12, 3)->default(0)->after('stock_in_transit'); // приход не внесён в iiko
        });

        // Расход по точкам: текущий период и два прошлых месяца (M-1, M-2) — вход пикового расчёта.
        Schema::create('fact_consumption_branch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('dim_products')->cascadeOnDelete();
            $table->string('branch'); // istiklol | siti | zavodskaya
            $table->string('period'); // current | m1 | m2
            $table->date('as_of'); // дата выгрузки
            $table->decimal('qty', 14, 3)->default(0); // расход за период (не в день)
            $table->timestamps();

            $table->unique(['product_id', 'branch', 'period', 'as_of']);
        });

        Schema::table('fact_forecast_results', function (Blueprint $table) {
            $table->decimal('base_rate', 12, 4)->nullable()->after('d_final');
            $table->decimal('safe_rate', 12, 4)->nullable()->after('base_rate');
            $table->unsignedSmallInteger('lead_days')->nullable()->after('safe_rate');
            $table->decimal('stock_total', 12, 3)->nullable()->after('lead_days'); // остаток + в пути + не внесено
            $table->date('decision_date')->nullable()->after('stock_total');
            $table->decimal('stock_at_arrival', 12, 3)->nullable()->after('decision_date');
            $table->decimal('stock_at_delay', 12, 3)->nullable()->after('stock_at_arrival');
            $table->unsignedInteger('order_places')->default(0)->after('stock_at_delay');
            $table->decimal('order_qty', 14, 3)->default(0)->after('order_places');
            $table->string('route_reason')->nullable()->after('logistician');
            $table->text('alerts')->nullable()->after('route_reason'); // предупреждения, разделитель ' | '
        });
    }

    public function down(): void
    {
        Schema::table('fact_forecast_results', function (Blueprint $table) {
            $table->dropColumn(['base_rate', 'safe_rate', 'lead_days', 'stock_total', 'decision_date',
                'stock_at_arrival', 'stock_at_delay', 'order_places', 'order_qty', 'route_reason', 'alerts']);
        });
        Schema::dropIfExists('fact_consumption_branch');
        Schema::table('fact_stock_balances', fn (Blueprint $t) => $t->dropColumn('stock_unposted'));
        Schema::table('dim_products', function (Blueprint $table) {
            $table->dropColumn(['pack_size', 'purchase_mode', 'manual_forecast', 'manual_forecast_reason',
                'current_days_override', 'name_cn', 'note']);
        });
    }
};
