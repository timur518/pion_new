<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->date('delivery_date_from')->nullable()->after('valid_until');
            $table->date('delivery_date_to')->nullable()->after('delivery_date_from');
        });
    }

    public function down(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->dropColumn(['delivery_date_from', 'delivery_date_to']);
        });
    }
};
