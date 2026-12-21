<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL может сохранить часть DDL, даже если миграция завершилась ошибкой.
        if (! Schema::hasColumn('users', 'bonus_balance')) {
            Schema::table('users', fn (Blueprint $table) => $table->unsignedInteger('bonus_balance')->default(0));
        }

        if (! Schema::hasColumn('site_settings', 'bonus_settings')) {
            Schema::table('site_settings', fn (Blueprint $table) => $table->json('bonus_settings')->nullable());
        }

        if (! Schema::hasTable('bonus_transactions')) {
            Schema::create('bonus_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable();
                $table->foreignId('order_id')->nullable();
                $table->foreignId('store_id')->nullable();
                $table->foreignId('actor_id')->nullable();
                $table->string('external_sale_id')->nullable();
                $table->string('operation', 32);
                $table->string('status', 16);
                $table->integer('points');
                $table->integer('reversal_delta')->default(0);
                $table->string('reason', 500);
                $table->string('operation_key')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
            });
        }

        foreach ([['user_id'], ['order_id'], ['user_id', 'status']] as $columns) {
            if (! Schema::hasIndex('bonus_transactions', $columns)) {
                Schema::table('bonus_transactions', fn (Blueprint $table) => $table->index($columns));
            }
        }

        if (! Schema::hasIndex('bonus_transactions', ['operation_key'], 'unique')) {
            Schema::table('bonus_transactions', fn (Blueprint $table) => $table->unique('operation_key'));
        }

        $foreignKeys = array_column(Schema::getForeignKeys('bonus_transactions'), 'columns');

        foreach (['user_id' => 'users', 'order_id' => 'orders', 'store_id' => 'stores', 'actor_id' => 'users'] as $column => $parent) {
            if (! in_array([$column], $foreignKeys, true)) {
                Schema::table('bonus_transactions', function (Blueprint $table) use ($column, $parent) {
                    $table->foreign($column)->references('id')->on($parent)->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bonus_transactions');
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn('bonus_settings'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('bonus_balance'));
    }
};
