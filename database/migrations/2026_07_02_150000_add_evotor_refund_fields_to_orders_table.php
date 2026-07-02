<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('evotor_refund_receipt_id')->nullable()->comment('ID документа возврата в Evotor API');
            $table->string('evotor_refund_receipt_uuid')->nullable()->comment('UUID документа возврата для опроса статуса');
            $table->timestamp('evotor_refund_fiscalized_at')->nullable()->comment('Время успешной фискализации возврата');
            $table->text('evotor_refund_error')->nullable()->comment('Текст ошибки при пробитии возврата');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'evotor_refund_receipt_id',
                'evotor_refund_receipt_uuid',
                'evotor_refund_fiscalized_at',
                'evotor_refund_error',
            ]);
        });
    }
};
