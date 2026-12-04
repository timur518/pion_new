<?php

namespace App\Models;

use App\Traits\HasChangeHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasChangeHistory, SoftDeletes;
    protected $fillable = [
        'name',
        'description',
        'price',
        'sale_price',
        'width',
        'height',
        'sort_order',
        'is_active',
        'source_product_id',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::forceDeleting(function (Product $product) {
            $imagePaths = $product->images()
                ->pluck('image')
                ->filter()
                ->unique()
                ->values();

            $disk = Storage::disk('public');

            foreach ($imagePaths as $path) {
                if ($disk->exists($path)) {
                    $disk->delete($path);
                }
            }

            $product->images()->delete();
        });
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class)->withPivot('quantity');
    }

    /**
     * Scope для фильтрации товаров только с активными ингредиентами
     * Исключает товары, у которых есть хотя бы один неактивный ингредиент
     */
    public function scopeWithActiveIngredients($query)
    {
        return $query->whereDoesntHave('ingredients', function ($q) {
            $q->where('ingredients.is_active', false);
        });
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function sourceProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'source_product_id');
    }
}
