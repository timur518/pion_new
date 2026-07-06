<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

    protected static function booted(): void
    {
        static::deleting(function (Tag $tag) {
            if (blank($tag->image)) {
                return;
            }

            $disk = Storage::disk('public');
            if ($disk->exists($tag->image)) {
                $disk->delete($tag->image);
            }
        });
    }
}
