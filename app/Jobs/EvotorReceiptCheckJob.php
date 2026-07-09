<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\EvotorService;
use App\Support\Logger\SiteLogger;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EvotorReceiptCheckJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const MAX_ATTEMPTS = 60; // ~5 минут (каждые 5 секунд)
    private const CHECK_INTERVAL = 5; // 5 секунд между попытками

    public int $tries = self::MAX_ATTEMPTS;
    public int $timeout = 600; // 10 минут

    public function __construct(
        private int $orderId,
        private string $receiptUuid,
        private bool $isRefund = false,
    ) {
        $this->queue = 'default';
    }

    public function handle(EvotorService $evotorService): void
    {
        $order = Order::find($this->orderId);

        if (!$order) {
            SiteLogger::error('EvotorReceiptCheckJob: заказ не найден', [
                'order_id' => $this->orderId,
            ]);
            return;
        }

        // Проверяем статус документа в Evotor
        $status = $evotorService->checkReceiptStatus($order->store, $this->receiptUuid);

        if (!$status) {
            if ($this->attempts() < self::MAX_ATTEMPTS) {
                $this->release(self::CHECK_INTERVAL);
            } else {
                // Исчерпаны все попытки
                $this->updateTargetFields($order, [
                    'error' => 'Не удалось получить статус документа после 60 попыток',
                ]);
                SiteLogger::error('EvotorReceiptCheckJob: исчерпаны все попытки', [
                    'order_id' => $this->orderId,
                ]);
            }
            return;
        }

        $documentStatus = $this->normalizeStatus($status);

        // Обработка различных статусов
        match ($documentStatus) {
            'READY' => $this->handleSuccess($order, $status),
            'FAILED' => $this->handleFailure($order, $status),
            'PROCESSING' => $this->handleProcessing(),
            default => $this->handleProcessing(), // PENDING, SEND_WAIT, WAIT и т.д.
        };
    }

    /**
     * Документ успешно зарегистрирован
     */
    private function handleSuccess(Order $order, array $status): void
    {
        $fiscalizedAt = $this->extractFiscalizedAt($status);
        $receiptId = $this->extractReceiptId($status);

        $this->updateTargetFields($order, [
            'receipt_id' => $receiptId,
            'receipt_uuid' => $status['uuid'] ?? null,
            'fiscalized_at' => $fiscalizedAt ?? now(),
            'error' => null,
        ]);

        SiteLogger::info('EvotorReceiptCheckJob: чек успешно пробит', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'receipt_id' => $status['id'] ?? null,
        ]);
    }

    /**
     * Ошибка при регистрации документа
     */
    private function handleFailure(Order $order, array $status): void
    {
        $errorText = $status['error']['text'] ?? 'Ошибка при фискализации';

        $this->updateTargetFields($order, [
            'receipt_id' => $this->extractReceiptId($status),
            'receipt_uuid' => $status['uuid'] ?? null,
            'error' => $errorText,
        ]);

        SiteLogger::error('EvotorReceiptCheckJob: ошибка при фискализации', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'error' => $status['error'] ?? null,
        ]);

        // TODO: Отправить уведомление админу об ошибке
    }

    /**
     * Документ еще обрабатывается - повторить через 5 секунд
     */
    private function handleProcessing(): void
    {
        if ($this->attempts() < self::MAX_ATTEMPTS) {
            $this->release(self::CHECK_INTERVAL);
        } else {
            SiteLogger::error('EvotorReceiptCheckJob: документ не обработан за 5 минут', [
                'order_id' => $this->orderId,
                'uuid' => $this->receiptUuid,
            ]);
        }
    }

    private function normalizeStatus(array $status): ?string
    {
        $rawStatus = strtoupper((string) ($status['documentStatus'] ?? $status['status'] ?? ''));

        return match ($rawStatus) {
            'DONE' => 'READY',
            'FAIL' => 'FAILED',
            'WAIT' => 'PROCESSING',
            default => $rawStatus !== '' ? $rawStatus : null,
        };
    }

    private function extractReceiptId(array $status): ?string
    {
        $value = $status['id'] ?? data_get($status, 'payload.fiscal_document_number');

        return $value !== null ? (string) $value : null;
    }

    private function extractFiscalizedAt(array $status): ?Carbon
    {
        $receiptDateTime = data_get($status, 'payload.receipt_datetime');
        if (!is_string($receiptDateTime) || $receiptDateTime === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('d.m.Y H:i:s', $receiptDateTime);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * При неудаче - повторить (по умолчанию)
     */
    public function failed(\Throwable $exception): void
    {
        SiteLogger::error('EvotorReceiptCheckJob: критическая ошибка', [
            'order_id' => $this->orderId,
            'uuid' => $this->receiptUuid,
            'error' => $exception->getMessage(),
        ]);

        $order = Order::find($this->orderId);
        if ($order) {
            $this->updateTargetFields($order, [
                'error' => 'Критическая ошибка при проверке статуса: ' . $exception->getMessage(),
            ]);
        }
    }

    /**
     * Обновить поля основного чека или чека возврата.
     *
     * @param array{receipt_id?: string|null, receipt_uuid?: string|null, fiscalized_at?: mixed, error?: string|null} $data
     */
    private function updateTargetFields(Order $order, array $data): void
    {
        $prefix = $this->isRefund ? 'evotor_refund_' : 'evotor_';

        $order->update(array_filter([
            $prefix . 'receipt_id' => $data['receipt_id'] ?? null,
            $prefix . 'receipt_uuid' => $data['receipt_uuid'] ?? null,
            $prefix . 'fiscalized_at' => $data['fiscalized_at'] ?? null,
            $prefix . 'error' => $data['error'] ?? null,
        ], static fn ($value) => $value !== null));
    }
}
