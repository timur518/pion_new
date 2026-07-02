<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('evotor_receipt_id')->nullable()->comment('ID документа в Evotor API');
            $table->string('evotor_receipt_uuid')->nullable()->comment('UUID для опроса статуса документа');
            $table->timestamp('evotor_fiscalized_at')->nullable()->comment('Время успешной фискализации');
            $table->text('evotor_error')->nullable()->comment('Текст ошибки при пробитии чека');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'evotor_receipt_id',
                'evotor_receipt_uuid',
                'evotor_fiscalized_at',
                'evotor_error',
            ]);
        });
    }
};
