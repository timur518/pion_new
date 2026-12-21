<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'quantity',
        'price',
        'total',
        'paid_kopecks',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_kopecks' => 'integer',
    ];

    /** @return array<int, array{quantity: int, unit_kopecks: int}> */
    public function paidUnits(): array
    {
        $quantity = (int) $this->quantity;
        $unit = intdiv($this->paid_kopecks, $quantity);
        $remainder = $this->paid_kopecks % $quantity;

        $lines = [['quantity' => $quantity - $remainder, 'unit_kopecks' => $unit]];
        if ($remainder > 0) {
            $lines[] = ['quantity' => $remainder, 'unit_kopecks' => $unit + 1];
        }

        return $lines;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}

