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
        Schema::create('fact_stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('dim_products')->cascadeOnDelete();
            $table->date('snapshot_date'); // дата выгрузки остатков из iiko
            $table->decimal('stock_current', 12, 3)->default(0); // Stock_current
            $table->decimal('stock_in_transit', 12, 3)->default(0); // Stock_in_transit
            $table->timestamps();

            $table->unique(['product_id', 'snapshot_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_stock_balances');
    }
};
