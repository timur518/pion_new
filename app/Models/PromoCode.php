<?php

namespace App\Models;

use App\Traits\BelongsToCity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\ActivitylogServiceProvider;

class PromoCode extends Model
{
    use BelongsToCity;

    protected $fillable = [
        'code',
        'usage_limit',
        'usage_count',
        'discount_amount',
        'discount_percent',
        'minimum_cart_amount',
        'is_single_use',
        'exclude_sale_products',
        'valid_from',
        'valid_until',
        'delivery_date_from',
        'delivery_date_to',
        'is_active',
        'super_admin_only_edit',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'minimum_cart_amount' => 'decimal:2',
        'is_single_use' => 'boolean',
        'exclude_sale_products'  => 'boolean',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'delivery_date_from' => 'date',
        'delivery_date_to' => 'date',
        'is_active' => 'boolean',
        'super_admin_only_edit' => 'boolean',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class);
    }

    public function changeHistory(): MorphMany
    {
        $history = $this->morphMany(ActivitylogServiceProvider::determineActivityModel(), 'subject');
        $history->whereHasMorph('causer', User::class, fn (Builder $users) => $users
            ->has('roles')
            ->whereDoesntHave('roles', fn (Builder $roles) => $roles->where('name', 'customer')));

        return $history;
    }

    public function getCityScopeRelation(): ?string
    {
        return 'cities';
    }
}
