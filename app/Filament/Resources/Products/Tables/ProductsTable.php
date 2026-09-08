<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('images.image')
                    ->label('Фото')
                    ->disk('public')
                    ->getStateUsing(fn ($record) => $record->images->first()?->image)
                    ->size(50)
                    ->circular()
                    ->extraImgAttributes([
                        'class' => 'transition-transform duration-200 ease-out hover:scale-[7] hover:z-20 hover:shadow-2xl',
                    ]),
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->summarize(Count::make()->label('Товаров')),
                TextColumn::make('categories.name')
                    ->label('Категории')
                    ->badge()
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Цена')
                    ->sortable()
                    ->formatStateUsing(function ($state, $record) {
                        $price = number_format($state, 0, ',', ' ') . ' ₽';
                        if ($record->sale_price) {
                            $salePrice = number_format($record->sale_price, 0, ',', ' ') . ' ₽';
                            return "{$salePrice} / {$price}";
                        }
                        return $price;
                    }),
                TextColumn::make('cities.name')
                    ->label('Города')
                    ->badge()
                    ->sortable()
                    ->color('info')
                    ->listWithLineBreaks()
                    ->searchable(),
                TextColumn::make('tags.name')
                    ->label('Теги')
                    ->badge()
                    ->color('gray')
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Статус')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('categories')
                    ->label('Категория')
                    ->relationship('categories', 'name'),
                SelectFilter::make('cities')
                    ->label('Город')
                    ->relationship('cities', 'name', hasEmptyOption: true),
                SelectFilter::make('is_active')
                    ->label('Статус')
                    ->options([
                        '1' => 'Активен',
                        '0' => 'Неактивен',
                    ]),
                TrashedFilter::make()
                    ->label('Удалённые'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->label(''),
                RestoreAction::make()->label(''),
                ForceDeleteAction::make()->label(''),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
