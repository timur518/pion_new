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
        Schema::table('stores', function (Blueprint $table) {
            // Yandex Pay настройки
            $table->boolean('yandex_pay_enabled')->default(false)->after('yookassa_secret_key');
            $table->string('yandex_pay_merchant_id')->nullable()->after('yandex_pay_enabled');
            $table->string('yandex_pay_api_key')->nullable()->after('yandex_pay_merchant_id');
            $table->decimal('yandex_pay_min_amount', 10, 2)->nullable()->after('yandex_pay_api_key');

            // Эвотор базовые настройки (group_id был здесь изначально)
            $table->string('evotor_group_id')->nullable()->after('yandex_pay_min_amount');
            $table->string('evotor_token')->nullable()->after('evotor_group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'yandex_pay_enabled',
                'yandex_pay_merchant_id',
                'yandex_pay_api_key',
                'yandex_pay_min_amount',
                'evotor_group_id',
                'evotor_token',
            ]);
        });
    }
};
