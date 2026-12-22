<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\BonusOperation;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentType;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\OrderItem;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\TextSize;
use Filament\Support\Enums\FontWeight;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;


class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'Заказ #' . $this->record->order_number;
    }

    protected function getAllRelationManagers(): array
    {
        return array_reverse(parent::getAllRelationManagers(), preserve_keys: true);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        $bonusDebit = $this->getRecord()->bonusTransactions()
            ->where('operation', BonusOperation::Debit->value)
            ->first();
        $legacyItemTotals = $this->legacyDiscountedItemTotals();

        return $schema
            ->components([
                Section::make('Общая информация')
                    ->schema([
                        TextEntry::make('order_number')
                            ->label('Номер заказа'),
                        TextEntry::make('status')
                            ->label('Статус заказа')
                            ->badge()
                            ->formatStateUsing(fn (string $state) => OrderStatus::tryFrom($state)?->label() ?? $state)
                            ->color(fn (string $state) => OrderStatus::tryFrom($state)?->color() ?? 'gray'),
                        TextEntry::make('created_at')
                            ->label('Дата оформления')
                            ->dateTime('d.m.Y H:i'),
                        TextEntry::make('payment_type')
                            ->label('Тип оплаты')
                            ->badge()
                            ->color('success')
                            ->icon('heroicon-o-credit-card')
                            ->formatStateUsing(fn (string $state) => PaymentType::tryFrom($state)?->label() ?? $state),
                        TextEntry::make('promo_code')
                            ->label('Промокод')
                            ->badge()
                            ->color('info')
                            ->icon('heroicon-o-ticket')
                            ->placeholder('—'),
                        TextEntry::make('courier')
                            ->label('Курьер')
                            ->badge()
                            ->color('gray')
                            ->icon('heroicon-o-truck')
                            ->placeholder('—'),
                    ])
                    ->columns(6)
                    ->columnSpanFull(),

                Section::make('Информация о доставке')
                    ->schema([
                        TextEntry::make('city.name')
                            ->label('Город')
                            ->badge()
                            ->color('info')
                            ->placeholder('—'),
                        TextEntry::make('store.address')
                            ->label('Магазин')
                            ->badge()
                            ->color('info')
                            ->wrap()
                            ->placeholder('—'),
                        TextEntry::make('delivery_type')
                            ->label('Тип доставки')
                            ->badge()
                            ->color('gray')
                            ->icon('heroicon-o-truck')
                            ->formatStateUsing(fn (?string $state) => $state ? (DeliveryType::tryFrom($state)?->label() ?? $state) : '—'),
                        TextEntry::make('delivery_address')
                            ->label('Адрес доставки')
                            ->icon('heroicon-o-map-pin')
                            ->wrap()
                            ->copyable()
                            ->placeholder('—')
                            ->columnSpan(1),
                        TextEntry::make('delivery_date')
                            ->label('Дата получения')
                            ->date('d.m.Y')
                            ->badge()
                            ->color('warning')
                            ->icon('heroicon-o-calendar')
                            ->placeholder('—'),
                        TextEntry::make('delivery_time')
                            ->label('Время получения')
                            ->badge()
                            ->color('warning')
                            ->icon('heroicon-o-clock')
                            ->placeholder('—'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Заказчик')
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Имя')
                            ->placeholder('—'),
                        TextEntry::make('user.email')
                            ->label('Email')
                            ->placeholder('—'),
                        TextEntry::make('customer_phone')
                            ->label('Телефон')
                            ->badge()
                            ->color('info')
                            ->icon('heroicon-o-phone')
                            ->copyable()
                            ->placeholder('—'),
                        TextEntry::make('is_anonymous')
                            ->label('Анонимный заказ')
                            ->badge()
                            ->color('danger')
                            ->icon('heroicon-o-user')
                            ->formatStateUsing(fn (bool $state) => $state ? 'Да' : 'Нет'),
                    ])
                    ->columns(2),

                Section::make('Получатель заказа')
                    ->schema([
                        TextEntry::make('recipient_name')
                            ->label('ФИО получателя')
                            ->badge()
                            ->color('info')
                            ->icon('heroicon-o-user')
                            ->placeholder('—'),
                        TextEntry::make('recipient_phone')
                            ->label('Телефон получателя')
                            ->badge()
                            ->color('info')
                            ->copyable()
                            ->icon('heroicon-o-phone')
                            ->placeholder('—'),
                        TextEntry::make('recipient_social')
                            ->label('Cоц-сеть получателя')
                            ->placeholder('—'),
                        TextEntry::make('comment')
                            ->label('Комментарий к заказу')
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Список товаров')
                    ->schema([
                        View::make('filament.orders.order-items-styles'),
                        RepeatableEntry::make('items')
                            ->extraAttributes(['class' => 'order-items-table'])
                            ->placeholder('В заказе нет товаров')
                            ->label('Товары')
                            ->table([
                                TableColumn::make('ID')->width('60px'),
                                TableColumn::make('Превью')->width('70px'),
                                TableColumn::make('Название товара')->width('200px'),
                                TableColumn::make('Кол-во')->width('80px'),
                                TableColumn::make('Цена за шт. до скидок')->width('100px'),
                                TableColumn::make('Сумма до скидок')->width('100px'),
                                TableColumn::make('Итог по позиции')->width('145px'),
                            ])
                            ->schema([
                                TextEntry::make('product_id')->label('ID товара')->placeholder('—'),
                                ImageEntry::make('product.images.image')
                                    ->label('Превью')
                                    ->placeholder('—')
                                    ->disk('public')
                                    ->getStateUsing(fn ($record) => $record->product?->images->first()?->image)
                                    ->circular()
                                    ->size(50)
                                    ->url(fn ($record) => $record->product?->images->first()?->image
                                        ? asset('storage/' . $record->product->images->first()->image)
                                        : null)
                                    ->openUrlInNewTab(),
                                TextEntry::make('product_name')
                                    ->label('Название товара')
                                    ->url(function ($record) {
                                        $product = $record->product;
                                        if (!$product) {
                                            return null;
                                        }
                                        $category = $product->categories->first();
                                        $slug = $category?->slug ?? 'product';
                                        return "https://pionflo.ru/{$slug}/{$product->id}";
                                    })
                                    ->openUrlInNewTab(),
                                TextEntry::make('quantity')->label('Количество'),
                                TextEntry::make('price')
                                    ->label('Цена за шт. до скидок')
                                    ->money('RUB'),
                                TextEntry::make('total')
                                    ->label('Сумма до скидок')
                                    ->money('RUB'),
                                TextEntry::make('paid_kopecks')
                                    ->label('Итог по позиции')
                                    ->state(function (OrderItem $record) use ($legacyItemTotals): ?float {
                                        $kopecks = $record->paid_kopecks ?? $legacyItemTotals[$record->getKey()] ?? null;

                                        return $kopecks === null ? null : $kopecks / 100;
                                    })
                                    ->money('RUB')
                                    ->helperText(function (OrderItem $record): ?string {
                                        if ($record->paid_kopecks === null || $record->quantity <= 1) {
                                            return null;
                                        }

                                        return implode(' + ', array_map(
                                            fn (array $line): string => $line['quantity'].' шт. × '.Number::currency($line['unit_kopecks'] / 100, 'RUB'),
                                            $record->paidUnits(),
                                        ));
                                    })
                                    ->placeholder('—'),
                            ]),
                    ])
                    ->extraAttributes([
                        'class' => 'overflow-x-auto -mx-4 px-4',
                    ])
                    ->columnSpanFull(),

                Section::make('UTM-метки и источник')
                    ->schema([
                        TextEntry::make('utm_source')
                            ->label('UTM Source')
                            ->badge()
                            ->color('gray')
                            ->placeholder('—'),
                        TextEntry::make('utm_medium')
                            ->label('UTM Medium')
                            ->badge()
                            ->color('gray')
                            ->placeholder('—'),
                        TextEntry::make('utm_campaign')
                            ->label('UTM Campaign')
                            ->badge()
                            ->color('gray')
                            ->placeholder('—'),
                        TextEntry::make('utm_content')
                            ->label('UTM Content')
                            ->badge()
                            ->color('gray')
                            ->placeholder('—'),
                        TextEntry::make('utm_term')
                            ->label('UTM Term')
                            ->badge()
                            ->color('gray')
                            ->placeholder('—'),
                        TextEntry::make('from')
                            ->label('Источник')
                            ->badge()
                            ->color('info')
                            ->placeholder('—'),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->collapsible()
                    ->collapsed(),

                // Итого — всегда видно, выделено
                Section::make()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => $bonusDebit ? 5 : 4])
                            ->schema([
                                TextEntry::make('subtotal')
                                    ->label('Товары до скидок')
                                    ->money('RUB')
                                    ->size(TextSize::Medium),
                                TextEntry::make('discount')
                                    ->label('Скидка по промокоду')
                                    ->money('RUB')
                                    ->size(TextSize::Medium)
                                    ->color('danger')
                                    ->formatStateUsing(fn ($state) => $state > 0 ? "-{$state}" : '0'),
                                TextEntry::make('bonus_discount')
                                    ->label('Оплата баллами')
                                    ->visible($bonusDebit !== null)
                                    ->state($bonusDebit ? number_format(abs($bonusDebit->points), 0, ',', ' ').' Б' : null)
                                    ->helperText($bonusDebit?->status->label())
                                    ->size(TextSize::Medium),
                                TextEntry::make('delivery_cost')
                                    ->label('Доставка')
                                    ->money('RUB')
                                    ->size(TextSize::Medium)
                                    ->color('info'),
                                TextEntry::make('total')
                                    ->label('Итого к оплате')
                                    ->money('RUB')
                                    ->size(TextSize::Large)
                                    ->weight(FontWeight::Bold)
                                    ->color('success'),
                            ]),
                    ])->columnSpanFull(),
            ]);
    }

    /** @return array<int, int> */
    private function legacyDiscountedItemTotals(): array
    {
        $order = $this->getRecord();
        $discount = (int) round((float) $order->discount * 100);
        if ($discount <= 0) {
            return [];
        }

        $items = $order->loadMissing('items')->items;
        if ($items->contains(fn (OrderItem $item): bool => $item->paid_kopecks !== null)) {
            return [];
        }

        $totals = $items->sortBy('id')->mapWithKeys(fn (OrderItem $item): array => [
            $item->id => max(0, (int) round((float) $item->total * 100)),
        ]);
        $subtotal = $totals->sum();
        if ($subtotal === 0) {
            return [];
        }

        $discount = min($discount, $subtotal);
        $runningTotal = $allocatedDiscount = 0;
        $paid = [];
        foreach ($totals as $id => $total) {
            $runningTotal += $total;
            $discountThroughItem = $runningTotal === $subtotal
                ? $discount
                : (int) round($discount * ($runningTotal / $subtotal));
            $paid[$id] = $total - ($discountThroughItem - $allocatedDiscount);
            $allocatedDiscount = $discountThroughItem;
        }

        return $paid;
    }
}
