<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Tables\Columns\ProductImageColumn;
use App\Models\Product;
use App\Services\IngredientCostCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\EditAction;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PriceCheck extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static ?string $navigationLabel = 'Проверка цен';
    protected static ?string $title = 'Проверка цен';
    protected static string|\UnitEnum|null $navigationGroup = 'Товары';
    protected static ?int $navigationSort = 2;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    /**
     * Минимальная себестоимость состава для каждого товара (product_id => cost).
     *
     * @var array<int, float>|null
     */
    protected ?array $minimumCostsByProductId = null;

    /**
     * Id товаров, у которых price или sale_price ниже себестоимости состава.
     *
     * @var array<int>|null
     */
    protected ?array $underpricedProductIds = null;

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
            ]);
    }

    /**
     * Базовый запрос товаров: те же ограничения по городу city_admin / super_admin,
     * что и в основном списке товаров (единая точка правды — ProductResource).
     */
    protected function getBaseQuery(): Builder
    {
        return ProductResource::getEloquentQuery()
            ->with(['ingredients', 'cities']);
    }

    /**
     * Считает себестоимость состава для каждого товара и определяет,
     * у каких товаров цена (price) или акционная цена (sale_price) ниже себестоимости.
     * Результат кэшируется в рамках запроса, чтобы не пересчитывать повторно.
     */
    protected function computePricingData(): void
    {
        if ($this->minimumCostsByProductId !== null) {
            return;
        }

        $calculator = app(IngredientCostCalculator::class);

        $minimumCosts = [];
        $underpriced = [];

        $this->getBaseQuery()->get()->each(function (Product $product) use ($calculator, &$minimumCosts, &$underpriced) {
            $composition = $product->ingredients->map(fn ($ingredient) => [
                'ingredient_id' => $ingredient->id,
                'quantity' => $ingredient->pivot->quantity,
            ])->all();

            $cityIds = $product->cities->pluck('id')->all();

            $minimumCost = $calculator->calculate($composition, $cityIds)['max'];
            $minimumCosts[$product->id] = $minimumCost;

            $priceViolates = (float) $product->price < $minimumCost;
            $saleViolates = filled($product->sale_price) && (float) $product->sale_price < $minimumCost;

            if ($priceViolates || $saleViolates) {
                $underpriced[] = $product->id;
            }
        });

        $this->minimumCostsByProductId = $minimumCosts;
        $this->underpricedProductIds = $underpriced;
    }

    protected function getMinimumCostFor(int $productId): float
    {
        $this->computePricingData();

        return $this->minimumCostsByProductId[$productId] ?? 0.0;
    }

    /**
     * @return array<int>
     */
    protected function getUnderpricedProductIds(): array
    {
        $this->computePricingData();

        return $this->underpricedProductIds;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getBaseQuery()->whereIn('products.id', $this->getUnderpricedProductIds()))
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Товаров с заниженной ценой не найдено')
            ->emptyStateDescription('Все товары продаются по цене не ниже себестоимости состава. Отличная работа!')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                ProductImageColumn::make('images.image')
                    ->label('Фото'),
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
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
                TextColumn::make('minimum_cost')
                    ->label('Минимальная стоимость')
                    ->state(fn (Product $record) => $this->getMinimumCostFor($record->id))
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', ' ') . ' ₽')
                    ->color('danger')
                    ->weight('bold'),
                TextColumn::make('cities.name')
                    ->label('Города')
                    ->badge()
                    ->sortable()
                    ->color('info')
                    ->listWithLineBreaks()
                    ->searchable(),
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
                EditAction::make()
                    ->url(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
