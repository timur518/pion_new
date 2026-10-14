<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Tables\Columns\ProductImageColumn;
use App\Models\OrderItem;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TopSellingProductsWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public function productsQuery(): Builder
    {
        // whereHas preserves the order's city scope before aggregating sales.
        $sales = OrderItem::query()
            ->select('product_id')
            ->selectRaw('SUM(quantity) as sold_quantity')
            ->whereHas('order', fn (Builder $query) => $query->whereNotIn('status', [
                OrderStatus::NEW->value,
                OrderStatus::CANCELLED->value,
            ]))
            ->groupBy('product_id');

        return Product::query()
            ->joinSub($sales, 'product_sales', 'products.id', '=', 'product_sales.product_id')
            ->select('products.*', 'product_sales.sold_quantity')
            ->with('images')
            ->orderByDesc('sold_quantity')
            ->orderBy('products.id')
            ->limit(20);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('ТОП-20 продаваемых товаров')
            ->description('Продано единиц за всё время, без новых и отменённых заказов.')
            ->query(fn (): Builder => $this->productsQuery())
            ->columns([
                ProductImageColumn::make('images.image')
                    ->label('Фото'),
                TextColumn::make('name')
                    ->label('Название товара')
                    ->wrap(),
                TextColumn::make('price')
                    ->label('Текущая стоимость')
                    ->money('RUB')
                    ->description(fn (Product $record): ?string => $record->sale_price !== null
                        ? 'Акционная: ' . number_format((float) $record->sale_price, 2, ',', ' ') . ' ₽'
                        : null),
                TextColumn::make('sold_quantity')
                    ->label('Продано, шт.')
                    ->numeric(decimalPlaces: 0)
                    ->alignEnd(),
            ])
            ->paginated(false)
            ->poll('60s')
            ->emptyStateHeading('Нет проданных товаров')
            ->emptyStateDescription('Товары появятся после первых продаж.');
    }
}
