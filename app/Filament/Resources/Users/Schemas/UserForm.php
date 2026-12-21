<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('bonus_balance_display')
                    ->label('Бонусный баланс')
                    ->content(fn (?User $record): int => (int) $record?->bonus_balance)
                    ->visibleOn('edit'),
                Placeholder::make('order_count_display')
                    ->label('Количество заказов')
                    ->content(fn (?User $record): int => $record?->orders()->count() ?? 0)
                    ->visibleOn('edit'),
                TextInput::make('name')
                    ->label('Имя')
                    ->required(),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required(),
                TextInput::make('phone')
                    ->label('Телефон')
                    ->placeholder('+7 (___) ___-__-__'),
                //DateTimePicker::make('email_verified_at'),
                TextInput::make('password')
                    ->label('Пароль')
                    ->password()
                    ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
                Select::make('roles')
                    ->label('Роли')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable(),
                Select::make('city_id')
                    ->label('Город')
                    ->relationship('city', 'name')
                    ->preload()
                    ->searchable(),
            ]);
    }
}
