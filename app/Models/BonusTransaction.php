<?php

namespace App\Models;

use App\Enums\BonusOperation;
use App\Enums\BonusTransactionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class BonusTransaction extends Model
{
    protected $fillable = [
        'user_id', 'order_id', 'store_id', 'actor_id', 'external_sale_id',
        'operation', 'points', 'reason', 'operation_key',
    ];

    protected $attributes = ['status' => 'pending'];

    protected $casts = [
        'operation' => BonusOperation::class,
        'status' => BonusTransactionStatus::class,
        'points' => 'integer',
        'reversal_delta' => 'integer',
        'approved_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Вызывать внутри транзакции с заблокированной строкой пользователя.
     */
    public function transition(BonusTransactionStatus $status, User $user, int $available): void
    {
        if ($this->status === $status || $this->status === BonusTransactionStatus::Cancelled) {
            return;
        }

        if ($status === BonusTransactionStatus::Approved) {
            if ($this->points < 0 && -$this->points > $available) {
                throw ValidationException::withMessages(['points' => 'Недостаточно доступных бонусных баллов.']);
            }

            if ($this->points > 0 && $user->bonus_balance + $this->points > 4294967295) {
                throw ValidationException::withMessages(['points' => 'Превышен допустимый бонусный баланс.']);
            }

            $user->bonus_balance += $this->points;
            $this->approved_at = now();
        }

        if ($status === BonusTransactionStatus::Cancelled) {
            if ($this->status === BonusTransactionStatus::Approved) {
                $this->reversal_delta = $this->points < 0 ? -$this->points : -min($available, $this->points);
                $user->bonus_balance += $this->reversal_delta;
            }

            $this->cancelled_at = now();
        }

        $user->save();
        $this->status = $status;
        $this->save();
    }
}
