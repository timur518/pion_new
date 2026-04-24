<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Новые поля в таблице промокодов
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->decimal('minimum_cart_amount', 10, 2)->nullable()->after('discount_percent');
            $table->boolean('is_single_use')->default(false)->after('minimum_cart_amount');
        });

        // Pivot: промокод — товары (алфавитный порядок: product < promo_code)
        Schema::create('product_promo_code', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['promo_code_id', 'product_id']);
        });

        // Pivot: промокод — категории
        Schema::create('category_promo_code', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['promo_code_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_promo_code');
        Schema::dropIfExists('product_promo_code');

        Schema::table('promo_codes', function (Blueprint $table) {
            $table->dropColumn(['minimum_cart_amount', 'is_single_use']);
        });
    }
};
