<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\BelongsToCity;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasApiTokens, BelongsToCity;

    public function canAccessPanel(Panel $panel): bool
    {
        // Только пользователи с ролями super_admin или city_admin могут заходить в админку
        return $this->hasAnyRole(['super_admin', 'city_admin']);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'birth_date',
        'password',
        'city_id',
        'yandex_id',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress(): HasMany
    {
        return $this->hasMany(Address::class)->where('is_default', true);
    }

    public function bonusTransactions(): HasMany
    {
        return $this->hasMany(BonusTransaction::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Форматирование телефона в единый формат +7(XXX)XXX-XX-XX
     */
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if (!$value) {
                    return null;
                }

                // Оставляем только цифры
                $digits = preg_replace('/\D/', '', $value);

                // Если начинается с 8, заменяем на 7
                if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
                    $digits = '7' . substr($digits, 1);
                }

                // Если 10 цифр (без кода страны), добавляем 7
                if (strlen($digits) === 10) {
                    $digits = '7' . $digits;
                }

                // Если не 11 цифр — вернуть как есть
                if (strlen($digits) !== 11) {
                    return $value;
                }

                // Форматируем: +7(XXX)XXX-XX-XX
                return sprintf(
                    '+7(%s)%s-%s-%s',
                    substr($digits, 1, 3),
                    substr($digits, 4, 3),
                    substr($digits, 7, 2),
                    substr($digits, 9, 2)
                );
            },
        );
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bonus_balance' => 'integer',
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
