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
        Schema::create('dim_products', function (Blueprint $table) {
            $table->id();
            $table->uuid('iiko_id')->unique(); // UUID номенклатуры в iikoCloud (строго read-only ключ связи)
            $table->string('name');
            $table->string('article')->nullable();
            $table->string('unit')->nullable(); // единица измерения
            $table->char('abc_group', 1)->nullable(); // A | B | C
            $table->boolean('is_manual_only')->default(false); // флаг MANUAL_ONLY — статус "НЕ ЗАКУПАТЬ"
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('abc_group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dim_products');
    }
};
