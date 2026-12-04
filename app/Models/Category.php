<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = [
        'image',
        'menu_image',
        'name',
        'short_description',
        'slug',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeAssignableToProducts(Builder $query): Builder
    {
        return $query->whereNotIn('categories.id', [5, 6, 7, 8]);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });

        static::updating(function ($category) {
            if ($category->isDirty('name') && !$category->isDirty('slug')) {
                $category->slug = Str::slug($category->name);
            }
        });

        static::deleting(function (Category $category) {
            $disk = Storage::disk('public');

            if (filled($category->image) && $disk->exists($category->image)) {
                $disk->delete($category->image);
            }

            if (filled($category->menu_image) && $disk->exists($category->menu_image)) {
                $disk->delete($category->menu_image);
            }
        });
    }
}
