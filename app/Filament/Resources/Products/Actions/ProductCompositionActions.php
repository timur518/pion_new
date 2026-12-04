<?php

namespace App\Filament\Resources\Products\Actions;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Ingredient;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Collection;

class ProductCompositionActions
{
    public static function add(): BulkAction
    {
        return self::make('add_ingredients')
            ->label('Добавить составники')
            ->icon('heroicon-o-plus-circle')
            ->modalHeading('Добавить составники в выбранные товары')
            ->modalDescription('Укажите количество для каждого составника. Если составник уже есть в товаре, его количество будет заменено указанным.')
            ->modalSubmitActionLabel('Добавить')
            ->schema([
                Repeater::make('composition')
                    ->label('Составники')
                    ->schema([
                        Select::make('ingredient_id')
                            ->label('Составник')
                            ->options(fn () => Ingredient::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->required(),
                        TextInput::make('quantity')
                            ->label('Количество')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(2147483647)
                            ->default(1)
                            ->required(),
                    ])
                    ->columns(2)
                    ->minItems(1)
                    ->addActionLabel('Ещё составник')
                    ->reorderable(false),
            ])
            ->action(function (Collection $records, array $data): void {
                $composition = collect($data['composition'])->mapWithKeys(fn (array $item): array => [
                    $item['ingredient_id'] => ['quantity' => (int) $item['quantity']],
                ])->all();

                foreach (self::lockedProducts($records) as $product) {
                    $product->ingredients()->syncWithoutDetaching($composition);
                }
            })
            ->successNotificationTitle('Составники добавлены');
    }

    public static function remove(): BulkAction
    {
        return self::make('remove_ingredients')
            ->label('Убрать составники')
            ->icon('heroicon-o-minus-circle')
            ->color('danger')
            ->modalHeading('Убрать составники из выбранных товаров')
            ->modalDescription('Выбранные составники будут полностью удалены из состава отмеченных товаров. Остальные составники сохранятся.')
            ->modalSubmitActionLabel('Убрать')
            ->schema([
                Select::make('ingredient_ids')
                    ->label('Составники')
                    ->options(fn () => Ingredient::query()->orderBy('name')->pluck('name', 'id'))
                    ->multiple()
                    ->searchable()
                    ->required(),
            ])
            ->action(function (Collection $records, array $data): void {
                foreach (self::lockedProducts($records) as $product) {
                    $product->ingredients()->detach($data['ingredient_ids']);
                }
            })
            ->successNotificationTitle('Составники удалены');
    }

    private static function make(string $name): BulkAction
    {
        return BulkAction::make($name)
            ->authorize(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false)
            ->authorizeIndividualRecords('update')
            ->databaseTransaction()
            ->deselectRecordsAfterCompletion();
    }

    private static function lockedProducts(Collection $records): Collection
    {
        return ProductResource::getEloquentQuery()
            ->whereKey($records->modelKeys())
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }
}
