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
            // Эвотор управление чеками (добавлено для фискализации ФЗ-54)
            $table->boolean('evotor_enabled')->default(false)->after('evotor_token');
            $table->string('evotor_login')->nullable()->after('evotor_enabled');
            $table->string('evotor_password')->nullable()->after('evotor_login');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'evotor_enabled',
                'evotor_login',
                'evotor_password',
            ]);
        });
    }
};
