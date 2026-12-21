<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('order_items', 'paid_kopecks')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->unsignedBigInteger('paid_kopecks')->nullable();
            });
        }

        DB::table('personal_access_tokens')->where('name', 'guest_order_token')->delete();
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('paid_kopecks'));
    }
};
