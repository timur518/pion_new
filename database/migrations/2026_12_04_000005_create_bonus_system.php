<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('bonus_balance')->default(0);
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->json('bonus_settings')->nullable();
        });

        Schema::create('bonus_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->index();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete()->index();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('external_sale_id')->nullable();
            $table->string('operation', 32);
            $table->string('status', 16);
            $table->integer('points');
            $table->integer('reversal_delta')->default(0);
            $table->string('reason', 500);
            $table->string('operation_key')->nullable()->unique();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bonus_transactions');
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn('bonus_settings'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('bonus_balance'));
    }
};
