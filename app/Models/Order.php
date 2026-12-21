<?php

namespace App\Models;

use App\Enums\PaymentType;
use App\Traits\BelongsToCity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use RuntimeException;
use Spatie\Activitylog\ActivitylogServiceProvider;

class Order extends Model
{
    use BelongsToCity;
    protected $fillable = [
        'order_number',
        'status',
        'payment_type',
        'payment_status',
        'payment_id',
        'payment_url',
        'promo_code',
        'courier',
        'user_id',
        'customer_phone',
        'is_anonymous',
        'recipient_name',
        'recipient_phone',
        'recipient_social',
        'city_id',
        'store_id',
        'delivery_type',
        'delivery_address',
        'delivery_date',
        'delivery_time',
        'comment',
        'subtotal',
        'discount',
        'delivery_cost',
        'delivery_zone_id',
        'total',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'from',
        'evotor_receipt_id',
        'evotor_receipt_uuid',
        'evotor_fiscalized_at',
        'evotor_error',
        'evotor_refund_receipt_id',
        'evotor_refund_receipt_uuid',
        'evotor_refund_fiscalized_at',
        'evotor_refund_error',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'delivery_date' => 'date',
        'evotor_fiscalized_at' => 'timestamp',
        'evotor_refund_fiscalized_at' => 'timestamp',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'delivery_cost' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    protected function performUpdate(\Illuminate\Database\Eloquent\Builder $query)
    {
        if (! $this->isDirty(['status', 'payment_status'])) {
            return parent::performUpdate($query);
        }

        return $this->getConnection()->transaction(function () use ($query): bool {
            $current = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            foreach (['status', 'payment_status'] as $attribute) {
                if (! $this->isDirty($attribute)) {
                    $this->setAttribute($attribute, $current->getAttribute($attribute));
                    $this->syncOriginalAttribute($attribute);
                }
            }

            $saved = parent::performUpdate($query);
            if ($saved && $this->user_id && $this->bonusTransactions()->exists()) {
                app(\App\Services\BonusService::class)->syncOrder($this);
            }

            return $saved;
        });
    }

    public function scopeWithoutOfflineSales(Builder $query): Builder
    {
        return $query->where('payment_type', '!=', PaymentType::OFFLINE_SALE->value);
    }

    public function hasBonusPricing(): bool
    {
        return $this->exists && $this->items()->whereNotNull('paid_kopecks')->exists();
    }

    public function cancelPayment(bool $pendingOnly = true): bool
    {
        return $this->getConnection()->transaction(function () use ($pendingOnly): bool {
            $current = static::query()->lockForUpdate()->findOrFail($this->id);
            if ($current->payment_status === 'cancelled' || ($pendingOnly && $current->payment_status === 'succeeded')) {
                return false;
            }

            return $current->update(['status' => 'cancelled', 'payment_status' => 'cancelled']);
        }, attempts: 3);
    }

    public function bonusTransactions(): HasMany
    {
        return $this->hasMany(BonusTransaction::class);
    }

    public function changeHistory(): MorphMany
    {
        return $this->morphMany(ActivitylogServiceProvider::determineActivityModel(), 'subject');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public static function generateOrderNumber(?callable $candidateGenerator = null): string
    {
        $candidateGenerator ??= static fn (): int => mt_rand(10000, 99999);
        $maxAttempts = 20;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $orderNumber = (string) $candidateGenerator();

            if (!static::where('order_number', $orderNumber)->exists()) {
                return $orderNumber;
            }
        }

        throw new RuntimeException('Unable to generate a unique order number.');
    }
}
