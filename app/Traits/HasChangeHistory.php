<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\ActivitylogServiceProvider;

trait HasChangeHistory
{
    public function changeHistory(): MorphMany
    {
        $history = $this->morphMany(ActivitylogServiceProvider::determineActivityModel(), 'subject');
        $history->whereHasMorph('causer', User::class, fn (Builder $users) => $users
            ->has('roles')
            ->whereDoesntHave('roles', fn (Builder $roles) => $roles->where('name', 'customer')));

        return $history;
    }
}
