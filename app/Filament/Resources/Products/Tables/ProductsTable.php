<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\Actions\ProductCompositionActions;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Tables\Columns\ProductImageColumn;
use App\Models\Category;
use App\Models\Product;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->reorderable('sort_order')
            ->columns([
                ProductImageColumn::make('images.image')
                    ->label('Фото'),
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
                SelectFilter::make('ingredients')
                    ->label('Поиск по составнику')
                    ->relationship('ingredients', 'name')
                    ->searchable(),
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
                ViewAction::make()
                    ->visible(fn (Product $record): bool => ! ProductResource::canEdit($record)),
                DeleteAction::make()->label(''),
                RestoreAction::make()->label(''),
                ForceDeleteAction::make()->label(''),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('add_to_categories')
                        ->label('Добавить в категорию')
                        ->icon('heroicon-o-tag')
                        ->modalHeading('Добавить товары в категории')
                        ->modalDescription('Выбранные категории будут добавлены ко всем отмеченным товарам. Массовой отмены нет. Чтобы убрать добавленную категорию, удалите её вручную в карточке каждого товара.')
                        ->modalSubmitActionLabel('Добавить')
                        ->schema([
                            Select::make('category_ids')
                                ->label('Категории')
                                ->options(fn () => Category::query()->assignableToProducts()->orderBy('name')->pluck('name', 'id'))
                                ->multiple()
                                ->searchable()
                                ->required(),
                        ])
                        ->authorizeIndividualRecords('update')
                        ->databaseTransaction()
                        ->action(function (Collection $records, array $data): void {
                            $products = ProductResource::getEloquentQuery()
                                ->whereKey($records->modelKeys())
                                ->orderBy('id')
                                ->lockForUpdate()
                                ->get();

                            foreach ($products as $product) {
                                $product->categories()->syncWithoutDetaching($data['category_ids']);
                            }
                        })
                        ->successNotificationTitle('Категории добавлены')
                        ->deselectRecordsAfterCompletion(),
                    ProductCompositionActions::add(),
                    ProductCompositionActions::remove(),
                    BulkAction::make('activate')
                        ->label('Активировать товары')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Активировать выбранные товары?')
                        ->modalDescription('Все выбранные товары будут переведены в статус "Активен".')
                        ->modalSubmitActionLabel('Активировать')
                        ->action(function (Collection $records): void {
                            Product::query()->whereKey($records->modelKeys())->update([
                                'is_active' => true,
                            ]);
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('deactivate')
                        ->label('Отключить товары')
                        ->icon('heroicon-o-no-symbol')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Отключить выбранные товары?')
                        ->modalDescription('Все выбранные товары будут переведены в статус "Отключен".')
                        ->modalSubmitActionLabel('Отключить')
                        ->action(function (Collection $records): void {
                            Product::query()->whereKey($records->modelKeys())->update([
                                'is_active' => false,
                            ]);
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
