<?php

namespace App\Services;

use App\Enums\BonusOperation;
use App\Enums\BonusTransactionStatus;
use App\Models\BonusTransaction;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BonusService
{
    public const DEFAULT_SETTINGS = [
        'enabled' => false,
        'earn_percent' => 5,
        'earn_on_delivery' => false,
        'earn_on_sale_items' => false,
        'earn_with_promo' => false,
        'spend_with_promo' => false,
        'max_spend_percent' => 50,
        'minimum_order_rubles' => 1000,
        'minimum_spend_points' => 100,
        'welcome_enabled' => false,
        'welcome_points' => 300,
    ];

    public function settings(): array
    {
        return array_replace(self::DEFAULT_SETTINGS, SiteSetting::query()->value('bonus_settings') ?? []);
    }

    /**
     * @param array<int, array{paid_kopecks: int, on_sale: bool}> $items Итоги позиций после распределения всех скидок.
     */
    public function calculateEarnings(array $items, int $deliveryKopecks = 0, bool $hasPromo = false): int
    {
        $settings = $this->settings();

        if (! $settings['enabled'] || ($hasPromo && ! $settings['earn_with_promo'])) {
            return 0;
        }

        $eligibleKopecks = $settings['earn_on_delivery'] ? $deliveryKopecks : 0;
        foreach ($items as $item) {
            if ($settings['earn_on_sale_items'] || ! $item['on_sale']) {
                $eligibleKopecks += $item['paid_kopecks'];
            }
        }

        return $this->percentInWholePoints(max(0, $eligibleKopecks), $settings['earn_percent']);
    }

    public function availableBalance(User $user): int
    {
        return $this->availableFromBalance($user->getKey(), (int) User::query()->whereKey($user)->value('bonus_balance'));
    }

    /**
     * $capacityKopecks — сколько скидки ещё можно распределить по товарам,
     * оставив минимум 100 копеек за каждую единицу после всех скидок.
     */
    public function spendingLimit(
        User $user,
        int $payableBeforeBonusesKopecks,
        int $capacityKopecks,
        bool $hasPromo = false,
    ): int {
        return $this->limit($this->settings(), $this->availableBalance($user), $payableBeforeBonusesKopecks, $capacityKopecks, $hasPromo);
    }

    public function adjustManually(User $customer, User $actor, int $points, string $reason, string $operationKey): BonusTransaction
    {
        $reason = trim($reason);

        if ($points === 0 || $points < -2147483647 || $points > 2147483647) {
            throw ValidationException::withMessages(['points' => 'Укажите допустимое количество баллов.']);
        }

        if ($reason === '' || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages(['reason' => 'Укажите причину длиной до 500 символов.']);
        }

        return $this->withLockedUser($customer->getKey(), function (User $user) use ($actor, $points, $reason, $operationKey) {
            $existing = BonusTransaction::query()->where('operation_key', $operationKey)->where('user_id', $user->id)->first();
            if ($existing) {
                return $existing;
            }

            $this->requireEnabled();
            $transaction = $user->bonusTransactions()->create([
                'actor_id' => $actor->id,
                'operation' => $points > 0 ? BonusOperation::ManualCredit : BonusOperation::ManualDebit,
                'points' => $points,
                'reason' => $reason,
                'operation_key' => $operationKey,
            ]);
            $transaction->transition(BonusTransactionStatus::Approved, $user, $this->availableFromBalance($user->id, $user->bonus_balance));

            return $transaction;
        });
    }

    public function grantWelcome(User $customer): void
    {
        $this->withLockedUser($customer->getKey(), function (User $user): void {
            $settings = $this->settings();
            $points = (int) $settings['welcome_points'];
            if (! $settings['enabled'] || ! $settings['welcome_enabled'] || $points <= 0) {
                return;
            }

            $transaction = $user->bonusTransactions()->firstOrCreate(
                ['operation_key' => "welcome:{$user->id}"],
                ['operation' => BonusOperation::Welcome, 'points' => $points, 'reason' => 'Регистрация'],
            );
            $transaction->transition(BonusTransactionStatus::Approved, $user, $user->bonus_balance);
        });
    }

    public function prepareOrder(
        Order $order,
        int $earnedPoints,
        int $spentPoints,
        int $payableBeforeBonusesKopecks,
        int $capacityKopecks,
        bool $hasPromo = false,
    ): void {
        if ($earnedPoints < 0 || $spentPoints < 0 || $earnedPoints > 2147483647 || $spentPoints > 2147483647) {
            throw ValidationException::withMessages(['points' => 'Недопустимое количество баллов.']);
        }

        $this->withLockedUser($order->user_id, function (User $user) use (
            $order, $earnedPoints, $spentPoints, $payableBeforeBonusesKopecks, $capacityKopecks, $hasPromo,
        ): void {
            if ($order->bonusTransactions()->exists()) {
                return;
            }

            $settings = $this->settings();
            if (! $settings['enabled'] && $spentPoints === 0) {
                return;
            }

            $limit = $this->limit(
                $settings, $this->availableFromBalance($user->id, $user->bonus_balance),
                $payableBeforeBonusesKopecks, $capacityKopecks, $hasPromo,
            );
            if ($spentPoints > 0 && ($spentPoints < $settings['minimum_spend_points'] || $spentPoints > $limit)) {
                throw ValidationException::withMessages(['points' => 'Количество баллов не соответствует условиям списания.']);
            }

            foreach ([[$earnedPoints, BonusOperation::Credit], [-$spentPoints, BonusOperation::Debit]] as [$points, $operation]) {
                if ($points !== 0) {
                    $order->bonusTransactions()->create([
                        'user_id' => $user->id,
                        'store_id' => $order->store_id,
                        'operation' => $operation,
                        'points' => $points,
                        'reason' => 'Заказ на сайте',
                        'operation_key' => "order:{$order->id}:{$operation->value}",
                    ]);
                }
            }
        });
    }

    public function confirmOrderPayment(Order $order): void
    {
        $this->transitionOrder($order, BonusTransactionStatus::Approved, BonusOperation::Debit);
    }

    public function completeOrder(Order $order): void
    {
        $this->transitionOrder($order, BonusTransactionStatus::Approved, BonusOperation::Credit);
    }

    public function cancelOrder(Order $order): void
    {
        $this->transitionOrder($order, BonusTransactionStatus::Cancelled);
    }

    private function transitionOrder(Order $order, BonusTransactionStatus $status, ?BonusOperation $operation = null): void
    {
        if (! $order->user_id) {
            return;
        }

        $this->withLockedUser($order->user_id, function (User $user) use ($order, $status, $operation): void {
            $transactions = $order->bonusTransactions()
                ->where('user_id', $user->id)
                ->when($operation, fn ($query) => $query->where('operation', $operation->value))
                ->orderBy('points')
                ->get();

            foreach ($transactions as $transaction) {
                $available = $this->availableFromBalance($user->id, $user->bonus_balance);
                if ($transaction->status === BonusTransactionStatus::Pending && $transaction->points < 0) {
                    $available -= $transaction->points;
                }
                $transaction->transition($status, $user, $available);
            }
        });
    }

    private function availableFromBalance(int $userId, int $balance): int
    {
        $reserved = BonusTransaction::query()
            ->where('user_id', $userId)
            ->where('status', BonusTransactionStatus::Pending->value)
            ->where('points', '<', 0)
            ->sum('points');

        return max(0, $balance + (int) $reserved);
    }

    private function limit(array $settings, int $available, int $payableKopecks, int $capacityKopecks, bool $hasPromo): int
    {
        if (! $settings['enabled']
            || ($hasPromo && ! $settings['spend_with_promo'])
            || $payableKopecks < (int) $settings['minimum_order_rubles'] * 100) {
            return 0;
        }

        $limit = min($available, $this->percentInWholePoints($payableKopecks, $settings['max_spend_percent']), intdiv(max(0, $capacityKopecks), 100));

        return $limit >= $settings['minimum_spend_points'] ? $limit : 0;
    }

    private function percentInWholePoints(int $kopecks, int|float|string $percent): int
    {
        $basisPoints = (int) round((float) $percent * 100);

        return intdiv($kopecks * $basisPoints, 1_000_000);
    }

    private function requireEnabled(): void
    {
        if (! $this->settings()['enabled']) {
            throw ValidationException::withMessages(['points' => 'Бонусная система выключена.']);
        }
    }

    private function withLockedUser(int $userId, Closure $operation): mixed
    {
        return DB::transaction(fn () => $operation(User::query()->lockForUpdate()->findOrFail($userId)), 3);
    }
}
