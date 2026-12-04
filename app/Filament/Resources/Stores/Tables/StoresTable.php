<?php

namespace App\Filament\Resources\Stores\Tables;

use App\Filament\Resources\Stores\StoreResource;
use App\Models\Store;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StoresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('city.name')
                    ->label('Город')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('address')
                    ->label('Адрес')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable(),
                TextColumn::make('legal_name')
                    ->label('Юр. лицо')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
                IconColumn::make('orders_blocked')
                    ->label('Заказы заблокированы')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('city')
                    ->label('Город')
                    ->relationship('city', 'name')
                    ->preload(),
                SelectFilter::make('is_active')
                    ->label('Статус')
                    ->options([
                        '1' => 'Активен',
                        '0' => 'Неактивен',
                    ]),
            ])
            ->recordActions([
                Action::make('delivery_zones')
                    ->label('Зоны')
                    ->icon('heroicon-o-map')
                    ->color('info')
                    ->modalHeading(fn ($record) => 'Зоны доставки: ' . $record->address)
                    ->modalContent(fn ($record) => view('filament.stores.delivery-zones-map', [
                        'store' => $record->load('deliveryZones'),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрыть')
                    ->modalWidth('4xl'),
                EditAction::make(),
                ViewAction::make()
                    ->visible(fn (Store $record): bool => ! StoreResource::canEdit($record)),
                DeleteAction::make()->label(''),
            ]);
    }
}
