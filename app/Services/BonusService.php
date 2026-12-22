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
    public function calculateEarnings(array $items, int $deliveryKopecks = 0, bool $hasPromo = false, ?array $settings = null): int
    {
        $settings ??= $this->settings();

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

    /**
     * @param array<int, array{total: int|float, quantity: int, product_id: int}> $items
     */
    public function quote(array $items, array $saleIds, int $promoKopecks, int $deliveryKopecks, ?User $user, int $points, bool $hasPromo): array
    {
        $totals = array_map(fn (array $item): int => (int) round($item['total'] * 100), $items);
        $capacities = array_map(
            fn (int $total, array $item): int => max(0, $total - 100 * $item['quantity']),
            $totals, $items,
        );
        $capacity = array_sum($capacities);
        foreach ($items as $index => $item) {
            if ($totals[$index] < 100 * $item['quantity']) {
                $capacity = 0;
                break;
            }
        }

        $payable = array_sum($totals) - $promoKopecks + $deliveryKopecks;
        $settings = $this->settings();
        $balance = $settings['enabled'] && $user
            ? (int) User::query()->whereKey($user)->value('bonus_balance')
            : 0;
        $available = $settings['enabled'] && $user ? $this->availableFromBalance($user->id, $balance) : 0;
        $remainingCapacity = max(0, $capacity - $promoKopecks);
        $limit = $this->limit($settings, $available, $payable, $remainingCapacity, $hasPromo);
        $minimumPoints = max(1, (int) $settings['minimum_spend_points']);
        $spendBasisPoints = (int) round((float) $settings['max_spend_percent'] * 100);
        $minimumPayable = (int) $settings['minimum_order_rubles'] * 100;
        if ($spendBasisPoints > 0) {
            $minimumPayable = max(
                $minimumPayable,
                intdiv($minimumPoints * 1_000_000 + $spendBasisPoints - 1, $spendBasisPoints),
            );
        }

        if ($points > 0 && ($points > $limit || $points < $settings['minimum_spend_points'])) {
            throw ValidationException::withMessages(['bonus_points' => 'Количество баллов не соответствует условиям списания.']);
        }

        $discount = $promoKopecks + $points * 100;
        $paid = $this->allocateDiscount($totals, $discount <= $capacity ? $capacities : $totals, $discount);

        $earnItems = array_map(
            fn (array $item, int $net): array => ['paid_kopecks' => $net, 'on_sale' => in_array($item['product_id'], $saleIds, true)],
            $items, $paid,
        );

        return [
            'enabled' => $settings['enabled'],
            'earned_points' => $this->calculateEarnings($earnItems, $deliveryKopecks, $hasPromo, $settings),
            'available_points' => $available,
            ...($settings['enabled'] && $user ? [
                'balance' => $balance,
                'spending_unavailable_reason' => $limit > 0 ? null : match (true) {
                    $hasPromo && ! $settings['spend_with_promo'] => 'При использовании промокода списание баллов недоступно',
                    $spendBasisPoints <= 0 => 'Списание баллов за заказ недоступно.',
                    $payable < $minimumPayable => 'Списать баллы можно при заказе от '.number_format($minimumPayable / 100, $minimumPayable % 100 === 0 ? 0 : 2, ',', ' ').' ₽',
                    $available < $minimumPoints => 'Минимальное списание баллов – '.number_format($minimumPoints, 0, ',', ' ').' Б',
                    default => 'Добавьте товары, чтобы списать минимум '.number_format($minimumPoints, 0, ',', ' ').' Б.',
                },
            ] : []),
            'maximum_spend_points' => $limit,
            'minimum_spend_points' => (int) $settings['minimum_spend_points'],
            'spend_with_promo' => (bool) $settings['spend_with_promo'],
            'spent_points' => $points,
            'total_kopecks' => $payable - $points * 100,
            'payable_kopecks' => $payable,
            'capacity_kopecks' => $remainingCapacity,
            'paid_items_kopecks' => $paid,
        ];
    }

    private function allocateDiscount(array $totals, array $capacities, int $discount): array
    {
        $paid = $totals;
        $weights = array_filter($totals, fn (int $value, int $index): bool => $value > 0 && $capacities[$index] > 0, ARRAY_FILTER_USE_BOTH);
        while ($discount > 0 && $weights !== []) {
            $weightTotal = array_sum($weights);
            $previous = $cumulative = $used = 0;
            foreach ($weights as $index => $weight) {
                $cumulative += $weight;
                $next = $cumulative === $weightTotal ? $discount : (int) floor($discount * ($cumulative / $weightTotal));
                $allocated = min($capacities[$index], $next - $previous);
                $previous = $next;
                $paid[$index] -= $allocated;
                $capacities[$index] -= $allocated;
                $used += $allocated;
                if ($capacities[$index] === 0) {
                    unset($weights[$index]);
                }
            }
            $discount -= $used;
        }

        return $paid;
    }

    public function orderSummary(Order $order): array
    {
        return $order->bonusTransactions
            ->whereIn('operation', [BonusOperation::Credit, BonusOperation::Debit])
            ->map(fn (BonusTransaction $transaction): array => [
                'operation' => $transaction->operation->value,
                'points' => abs($transaction->points),
                'status' => $transaction->status->value,
                'reversal_delta' => $transaction->reversal_delta,
            ])->values()->all();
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

    public function welcomePoints(array $settings): int
    {
        if (empty($settings['enabled']) || empty($settings['welcome_enabled'])) {
            return 0;
        }

        return max(0, (int) ($settings['welcome_points'] ?? self::DEFAULT_SETTINGS['welcome_points']));
    }

    public function grantWelcome(User $customer): void
    {
        $this->withLockedUser($customer->getKey(), function (User $user): void {
            $points = $this->welcomePoints($this->settings());
            if ($points === 0) {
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
                throw ValidationException::withMessages(['bonus_points' => 'Количество баллов не соответствует условиям списания.']);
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

    public function syncOrder(Order $order): void
    {
        if ($order->status === 'cancelled' || in_array($order->payment_status, ['cancelled', 'failed'], true)) {
            $this->cancelOrder($order);

            return;
        }

        if ($order->payment_status === 'succeeded' || ($order->payment_type === 'on_delivery' && $order->status === 'completed')) {
            $this->confirmOrderPayment($order);
            if ($order->status === 'completed') {
                $this->completeOrder($order);
            }
        }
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

    private function withLockedUser(int $userId, Closure $operation): mixed
    {
        return DB::transaction(fn () => $operation(User::query()->lockForUpdate()->findOrFail($userId)), 3);
    }
}
