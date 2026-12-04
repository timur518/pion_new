<?php

namespace App\Models;

use App\Enums\VatCode;
use App\Traits\BelongsToCity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\ActivitylogServiceProvider;

class Store extends Model
{
    use BelongsToCity;
    protected $fillable = [
        'city_id',
        'address',
        'phone',
        'email',
        'whatsapp_url',
        'telegram_chat_url',
        'telegram_channel_url',
        'max_chat_url',
        'max_group_url',
        'instagram_url',
        'vk_url',
        'telegram_chat_id',
        'notify_order_created',
        'latitude',
        'longitude',
        'yandex_maps_url',
        'yandex_maps_code',
        'working_hours',
        'min_delivery_time_minutes',
        'legal_name',
        'inn',
        'ogrn',
        'legal_address',
        'night_delivery_from',
        'night_delivery_to',
        'free_delivery_blocked_dates',
        'orders_blocked',
        'pickup_disabled',
        'yandex_metrika_counter_id',
        'payment_on_delivery',
        'payment_online',
        'yookassa_shop_id',
        'yookassa_secret_key',
        'yandex_pay_enabled',
        'yandex_pay_merchant_id',
        'yandex_pay_api_key',
        'yandex_pay_min_amount',
        'evotor_enabled',
        'evotor_group_id',
        'evotor_login',
        'evotor_password',
        'evotor_token',
        'sno',
        'vat_code',
        'is_active',
        'sort_order',
        'marquee_active',
        'marquee_text',
        'marquee_link',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'orders_blocked' => 'boolean',
        'pickup_disabled' => 'boolean',
        'yandex_metrika_counter_id' => 'integer',
        'notify_order_created' => 'boolean',
        'payment_on_delivery' => 'boolean',
        'payment_online' => 'boolean',
        'yandex_pay_enabled' => 'boolean',
        'yandex_pay_min_amount' => 'decimal:2',
        'vat_code' => VatCode::class,
        'is_active' => 'boolean',
        'marquee_active' => 'boolean',
        'min_delivery_time_minutes' => 'integer',
        'free_delivery_blocked_dates' => 'array',
        'inn' => 'string',
        'ogrn' => 'string',
    ];

    public function changeHistory(): MorphMany
    {
        return $this->morphMany(ActivitylogServiceProvider::determineActivityModel(), 'subject');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function deliveryPeriods(): HasMany
    {
        return $this->hasMany(DeliveryPeriod::class)->orderBy('sort_order');
    }

    public function deliveryZones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class)->orderBy('sort_order');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'store_id');
    }
}
