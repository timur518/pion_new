<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->formatStateUsing(fn ($state) => self::sanitizeUtf8($state)),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->formatStateUsing(fn ($state) => self::sanitizeUtf8($state)),
                TextColumn::make('roles.name')
                    ->label('Роли')
                    ->badge()
                    ->separator(', ')
                    ->formatStateUsing(fn ($state) => self::sanitizeUtf8($state)),
                TextColumn::make('city.name')
                    ->label('Город')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => self::sanitizeUtf8($state)),
                TextColumn::make('orders_count')
                    ->label('Заказы')
                    ->counts('orders')
                    ->sortable(),
                TextColumn::make('orders_sum_total')
                    ->label('Сумма заказов')
                    ->sum('orders', 'total')
                    ->money('RUB')
                    ->sortable(),
                TextColumn::make('last_order_at')
                    ->label('Последний заказ')
                    ->dateTime()
                    ->default('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Дата регистрации')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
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
                DeleteAction::make()
                ->label(''),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected static function sanitizeUtf8(mixed $value): mixed
    {
        if ($value instanceof Collection) {
            return $value->map(fn ($item) => self::sanitizeUtf8($item))->all();
        }

        if (is_array($value)) {
            return array_map(fn ($item) => self::sanitizeUtf8($item), $value);
        }

        if (is_string($value)) {
            $clean = iconv('UTF-8', 'UTF-8//IGNORE', $value);

            return $clean !== false ? $clean : '';
        }

        return $value;
    }
}
