<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Пользователь')
                    ->description(fn (User $record): ?string => $record->email)
                    ->searchable(['name', 'email']),
                //TextColumn::make('roles.name')
                //    ->label('Роли')
                //    ->badge()
                //    ->separator(', '),
                TextColumn::make('city.name')
                    ->label('Город')
                    ->sortable(),
                TextColumn::make('bonus_balance')
                    ->label('Бонусный баланс')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('orders_count')
                    ->label('Заказы')
                    ->counts('orders')
                    ->sum('orders', 'total')
                    ->numeric()
                    ->description(fn (User $record): string => Number::currency((float) $record->orders_sum_total, 'RUB', locale: 'ru'))
                    ->sortable(),
                TextColumn::make('orders_max_created_at')
                    ->label('Последний заказ')
                    ->max('orders', 'created_at')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Дата регистрации')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('bonus_balance')
                    ->label('Бонусный баланс')
                    ->schema([
                        TextInput::make('from')->label('Баланс от')->integer()->minValue(0),
                        TextInput::make('to')->label('Баланс до')->integer()->minValue(0),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['from'] ?? null), fn (Builder $query) => $query->where('bonus_balance', '>=', $data['from']))
                        ->when(filled($data['to'] ?? null), fn (Builder $query) => $query->where('bonus_balance', '<=', $data['to']))),
                Filter::make('order_count')
                    ->label('Количество заказов')
                    ->schema([
                        TextInput::make('from')->label('Заказов от')->integer()->minValue(0),
                        TextInput::make('to')->label('Заказов до')->integer()->minValue(0),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['from'] ?? null), fn (Builder $query) => $query->has('orders', '>=', (int) $data['from']))
                        ->when(filled($data['to'] ?? null), fn (Builder $query) => $query->has('orders', '<=', (int) $data['to']))),
                Filter::make('last_order')
                    ->label('Последний заказ')
                    ->schema([
                        DatePicker::make('from')->label('Последний заказ с'),
                        DatePicker::make('to')->label('Последний заказ по'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['from'] ?? null), fn (Builder $query) => $query
                            ->whereHas('orders', fn (Builder $orders) => $orders->whereDate('created_at', '>=', $data['from'])))
                        ->when(filled($data['to'] ?? null), fn (Builder $query) => $query
                            ->has('orders')
                            ->whereDoesntHave('orders', fn (Builder $orders) => $orders->whereDate('created_at', '>', $data['to'])))),
                Filter::make('email')
                    ->form([
                        TextInput::make('email')
                            ->label('Email')
                            ->placeholder('Поиск по email...'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['email'],
                            fn (Builder $query, $email): Builder => $query->where('email', 'like', "%{$email}%"),
                        );
                    }),
                SelectFilter::make('roles')
                    ->label('Роль')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),
                SelectFilter::make('city')
                    ->label('Город')
                    ->relationship('city', 'name')
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make()->visible(fn (User $record): bool => ! UserResource::canEdit($record)),
                DeleteAction::make()
                ->label(''),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
