<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $fillable = [
        'name',
        'color',
        'image',
        'sort_order',
        'is_active',
        'is_occasion',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_occasion' => 'boolean',
    ];
}
