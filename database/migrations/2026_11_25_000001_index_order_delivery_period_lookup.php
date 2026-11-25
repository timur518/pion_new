<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['store_id', 'delivery_date', 'delivery_time'], 'orders_delivery_period_lookup');
        });
    }

    public function down(): void
    {
        // InnoDB can replace the implicit foreign-key index with the composite index.
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)
            && !Schema::hasIndex('orders', ['store_id'])) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index('store_id', 'orders_store_id_foreign');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_delivery_period_lookup');
        });
    }
};
