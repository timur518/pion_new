<?php

namespace App\Http\Requests\Order;

use Illuminate\Support\Arr;

class BonusQuoteRequest extends StoreOrderRequest
{
    public function rules(): array
    {
        $rules = Arr::only(parent::rules(), [
            'bonus_points', 'promo_code', 'store_id', 'expected_delivery_store_id', 'city_id', 'delivery_type',
            'delivery_address', 'delivery_latitude', 'delivery_longitude', 'delivery_date', 'delivery_time',
            'items', 'items.*.product_id', 'items.*.quantity',
        ]);
        $rules['delivery_type'] = ['nullable', 'in:delivery,pickup'];
        $rules['delivery_date'] = ['nullable', 'date', 'after_or_equal:today'];
        $rules['delivery_time'] = ['nullable', 'string', 'max:50'];
        $rules['customer_phone'] = ['nullable', 'string', 'max:30'];

        return $rules;
    }
}
