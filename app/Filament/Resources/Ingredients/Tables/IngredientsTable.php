<?php

namespace App\Filament\Resources\Ingredients\Tables;

use App\Models\Ingredient;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class IngredientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Статус')
                    ->boolean(),
                TextColumn::make('city_price')
                    ->label('Цена в вашем городе')
                    ->state(function (Ingredient $record) {
                        $user = Auth::user();

                        if (! $user || $user->hasRole('super_admin') || ! $user->city_id) {
                            return null;
                        }

                        return $record->prices()
                            ->where('city_id', $user->city_id)
                            ->value('price');
                    })
                    ->formatStateUsing(function ($state) {
                        if (Auth::user()?->hasRole('super_admin')) {
                            return '';
                        }

                        return $state === null
                            ? '—'
                            : number_format((float) $state, 2, ',', ' ') . ' ₽';
                    }),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Статус')
                    ->options([
                        '1' => 'Активен',
                        '0' => 'Неактивен',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->label(''),
            ])
            ->toolbarActions([
            ]);
    }
}
