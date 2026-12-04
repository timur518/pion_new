<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Ingredient;
use App\Services\IngredientCostCalculator;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ProductForm
{
    /**
     * Считает себестоимость состава товара по городам (максимум среди всех городов товара).
     *
     * @return array{perCity: \Illuminate\Support\Collection, max: float}
     */
    protected static function calculateMinimumCost(Get $get): array
    {
        $composition = $get('composition') ?? [];
        $cityIds = $get('cities') ?? [];

        return app(IngredientCostCalculator::class)->calculate($composition, $cityIds);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Товар')
                    ->tabs([
                        Tabs\Tab::make('Основная информация')
                            ->schema([
                                Select::make('categories')
                                    ->label('Категории')
                                    ->relationship(
                                        'categories',
                                        'name',
                                        modifyQueryUsing: fn ($query) => $query->whereNotIn('categories.id', [5, 6, 7, 8]),
                                    )
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->required()
                                    ->validationMessages([
                                        'required' => 'Выберите категорию товара',
                                    ]),
                                Select::make('cities')
                                    ->label('Города')
                                    ->relationship('cities', 'name', modifyQueryUsing: function (Builder $query): Builder {
                                        $user = Auth::user();

                                        return $user?->hasRole('super_admin')
                                            ? $query
                                            : $query->whereKey($user?->city_id);
                                    })
                                    ->multiple()
                                    ->preload()
                                    ->required()
                                    ->rule(
                                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                            $cityId = Auth::user()?->city_id;

                                            if ($cityId === null || ! in_array($value, [[$cityId], [(string) $cityId]], true)) {
                                                $fail('Выберите только свой город.');
                                            }
                                        },
                                        condition: fn () => ! Auth::user()?->hasRole('super_admin'),
                                    )
                                    ->validationMessages([
                                        'required' => 'Выберите город',
                                    ])
                                    ->searchable()
                                    ->live(),
                                Select::make('tags')
                                    ->label('Теги товара')
                                    ->relationship('tags', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->searchable(),
                                TextInput::make('name')
                                    ->label('Название товара')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull()
                                    ->validationMessages([
                                        'required' => 'Введите название товара',
                                    ]),
                                RichEditor::make('description')
                                    ->label('Текстовое описание')
                                    ->columnSpanFull(),
                                Grid::make(3)
                                    ->schema([
                                        Section::make()
                                            ->schema([
                                                TextEntry::make('minimum_cost')
                                                    ->label('Минимальная стоимость товара')
                                                    ->live()
                                                    ->html()
                                                    ->state(function (Get $get) {
                                                        $composition = collect($get('composition') ?? [])
                                                            ->filter(fn (array $item) => filled($item['ingredient_id'] ?? null));

                                                        if ($composition->isEmpty()) {
                                                            return 'Составники не выбраны';
                                                        }

                                                        if (blank($get('cities'))) {
                                                            return 'Выберите хотя бы один город товара';
                                                        }

                                                        $result = self::calculateMinimumCost($get);

                                                        $max = number_format($result['max'], 2, ',', ' ');

                                                        // Разбивку по городам показываем только если товар доступен в нескольких городах
                                                        $breakdown = $result['perCity']->count() > 1
                                                            ? $result['perCity']
                                                                ->map(fn (array $city) => "{$city['name']}: " . number_format($city['cost'], 2, ',', ' ') . ' ₽')
                                                                ->implode(' &nbsp;|&nbsp; ')
                                                            : '';

                                                        return new HtmlString(
                                                            "<strong>{$max} ₽</strong>" .
                                                            ($breakdown ? "<br><small>{$breakdown}</small>" : '')
                                                        );
                                                    }),
                                            ])
                                            ->compact(),
                                        TextInput::make('price')
                                            ->label('Стоимость')
                                            ->required()
                                            ->numeric()
                                            ->minValue(0)
                                            ->suffix('₽')
                                            ->live(onBlur: true)
                                            ->rule(
                                                fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                                    $minimumCost = self::calculateMinimumCost($get)['max'];

                                                    if ((float) $value < $minimumCost) {
                                                        $fail('Стоимость не может быть ниже себестоимости состава товара (' . number_format($minimumCost, 2, ',', ' ') . ' ₽).');
                                                    }
                                                },
                                                condition: fn () => ! Auth::user()?->hasRole('super_admin'),
                                            )
                                            ->validationMessages([
                                                'required' => 'Введите стоимость товара',
                                            ]),
                                        TextInput::make('sale_price')
                                            ->label('Цена со скидкой')
                                            ->numeric()
                                            ->minValue(0)
                                            ->suffix('₽')
                                            ->rule(
                                                fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                                    $minimumCost = self::calculateMinimumCost($get)['max'];

                                                    if ((float) $value < $minimumCost) {
                                                        $fail('Акционная цена не может быть ниже себестоимости состава товара (' . number_format($minimumCost, 2, ',', ' ') . ' ₽).');
                                                    }
                                                },
                                                condition: fn (Get $get) => filled($get('sale_price')) && ! Auth::user()?->hasRole('super_admin'),
                                            ),
                                    ])
                                    ->columnSpanFull(),
                                TextInput::make('width')
                                    ->label('Ширина')
                                    ->numeric()
                                    ->minValue(0)
                                    ->suffix('см'),
                                TextInput::make('height')
                                    ->label('Высота')
                                    ->numeric()
                                    ->minValue(0)
                                    ->suffix('см'),
                                Toggle::make('is_active')
                                    ->label('Статус')
                                    ->default(true),
                            ])
                            ->columns(2),

                        Tabs\Tab::make('Состав')
                            ->schema([
                                Repeater::make('composition')
                                    ->label('Выберите, что входит в состав')
                                    ->schema([
                                        Select::make('ingredient_id')
                                            ->label('Составник')
                                            ->options(Ingredient::where('is_active', true)->pluck('name', 'id'))
                                            ->required()
                                            ->searchable()
                                            ->live(),
                                        TextInput::make('quantity')
                                            ->label('Кол-во')
                                            ->numeric()
                                            ->default(1)
                                            ->required()
                                            ->live(onBlur: true),
                                    ])
                                    ->columns(2)
                                    ->defaultItems(0)
                                    ->addActionLabel('Добавить составник')
                                    ->reorderable()
                                    ->collapsible()
                                    ->live(),
                            ]),

                        Tabs\Tab::make('Фотографии')
                            ->schema([
                                FileUpload::make('images')
                                    ->label('Загрузка фотографий')
                                    ->image()
                                    ->multiple()
                                    ->disk('public')
                                    ->directory('products')
                                    ->visibility('public')
                                    ->reorderable()
                                    ->imageEditor()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                    ->imagePreviewHeight('250')
                                    ->optimize('webp', 85)
                                    ->maxImageWidth(1024)
                                    ->panelLayout('grid'),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
