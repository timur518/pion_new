<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Jobs\DuplicateProductsJob;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Services\ProductDuplicationService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    public bool $duplicationStarted = false;

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getTabsContentComponent(),
                \Filament\Schemas\Components\View::make('filament.components.duplication-progress'),
                EmbeddedTable::make(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Добавить товар'),

            $this->getDuplicateAction(),
        ];
    }

    private function getDuplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label('Дублирование')
            ->icon('heroicon-o-document-duplicate')
            ->color('warning')
            ->visible(fn () => Auth::user()->hasRole('super_admin'))
            ->modalHeading('Дублирование / удаление дублей')
            ->modalWidth('lg')
            ->modalSubmitActionLabel('Выполнить')
            ->schema([
                Tabs::make('duplicate_or_delete')
                    ->tabs([
                        Tabs\Tab::make('Дублирование')
                            ->schema([
                                Select::make('source_city_id')
                                    ->label('Из какого города скопировать')
                                    ->options(City::query()->pluck('name', 'id'))
                                    ->required(fn (Get $get): bool => blank($get('delete_city_id')))
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, $state): void {
                                        $set('target_city_ids', array_values(array_filter(
                                            $get('target_city_ids') ?? [],
                                            fn ($id) => (int) $id !== (int) $state,
                                        )));
                                        $set('category_ids', []);
                                    }),

                                \Filament\Schemas\Components\Grid::make(1)
                                    ->schema(fn (Get $get): array => $get('source_city_id') && blank($get('delete_city_id')) ? [
                                        Select::make('category_ids')
                                            ->label('Категории')
                                            ->options(function () use ($get) {
                                                $sourceCityId = $get('source_city_id');

                                                return Category::query()
                                                    ->whereHas('products', function ($q) use ($sourceCityId) {
                                                        $q->whereHas('cities', fn ($cq) => $cq->where('cities.id', $sourceCityId));
                                                    })
                                                    ->pluck('name', 'id');
                                            })
                                            ->multiple()
                                            ->required(fn (Get $get): bool => blank($get('delete_city_id')))
                                            ->searchable()
                                            ->preload(),
                                    ] : [])
                                    ->key('categoryFields'),

                                Select::make('target_city_ids')
                                    ->label('В какие города скопировать')
                                    ->multiple()
                                    ->options(fn (Get $get) => City::query()
                                        ->when($get('source_city_id'), fn ($q, $v) => $q->where('id', '!=', $v))
                                        ->pluck('name', 'id'))
                                    ->required(fn (Get $get): bool => blank($get('delete_city_id')))
                                    ->searchable()
                                    ->preload(),
                            ]),
                        Tabs\Tab::make('Удаление дублей')
                            ->schema([
                                Select::make('delete_city_id')
                                    ->label('В каком городе удалить копии')
                                    ->options(City::query()->pluck('name', 'id'))
                                    ->required(fn (Get $get): bool => blank($get('source_city_id')) && blank($get('target_city_ids')) && blank($get('category_ids')))
                                    ->searchable()
                                    ->preload()
                                    ->helperText('ОПАСНАЯ ФУНКЦИЯ: Удаление скопированных товаров из города. Удалённые товары будут удалены вместе с файлами изображений.'),
                            ]),
                    ]),
            ])
            ->action(function (array $data): void {
                abort_unless(Auth::user()?->hasRole('super_admin'), 403);
                $isDuplicateMode = ! empty($data['source_city_id'])
                    && ! empty($data['target_city_ids'])
                    && ! empty($data['category_ids']);

                if (! $isDuplicateMode && ! empty($data['delete_city_id'])) {
                    $cityId = (int) $data['delete_city_id'];

                    $count = Product::query()
                        ->whereNotNull('source_product_id')
                        ->whereHas('cities', fn ($q) => $q->where('cities.id', $cityId))
                        ->count();

                    if ($count === 0) {
                        Notification::make()
                            ->title('В выбранном городе нет скопированных товаров')
                            ->warning()
                            ->send();

                        return;
                    }

                    $result = app(ProductDuplicationService::class)->deleteCopiedProductsInCity($cityId);

                    Notification::make()
                        ->title("Удалено из города: {$result['removed_from_city']}, полностью удалено товаров: {$result['deleted_products']}, файлов изображений: {$result['deleted_images']}")
                        ->success()
                        ->send();

                    return;
                }

                $user = Auth::user();

                // Проверяем, нет ли уже активного процесса
                $cacheKey = ProductDuplicationService::cacheKey($user->id);
                $progress = Cache::get($cacheKey);
                if ($progress && $progress['status'] === 'in_progress') {
                    Notification::make()
                        ->title('Процесс дублирования уже запущен')
                        ->warning()
                        ->send();

                    return;
                }

                $targetCityIds = ProductDuplicationService::validateTargets(
                    (int) ($data['source_city_id'] ?? 0),
                    $data['target_city_ids'] ?? [],
                );

                // Подсчитаем количество товаров для инициализации прогресса
                $count = Product::query()
                    ->whereHas('cities', fn ($q) => $q->where('cities.id', $data['source_city_id']))
                    ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $data['category_ids']))
                    ->count();

                if ($count === 0) {
                    Notification::make()
                        ->title('Нет товаров для копирования')
                        ->warning()
                        ->send();

                    return;
                }

                $lock = Cache::lock(ProductDuplicationService::lockKey($user->id), 7200);
                if (! $lock->get()) {
                    Notification::make()->title('Процесс дублирования уже запущен')->warning()->send();

                    return;
                }

                try {
                    // Инициализируем прогресс
                    Cache::put($cacheKey, [
                        'status' => 'in_progress',
                        'run_id' => $lock->owner(),
                        'total' => $count * count($targetCityIds),
                        'copied' => 0,
                        'skipped' => 0,
                    ], now()->addHours(2));

                    DuplicateProductsJob::dispatch(
                        (int) $data['source_city_id'],
                        $targetCityIds,
                        array_map('intval', $data['category_ids']),
                        $user->id,
                        $lock->owner(),
                    );
                } catch (\Throwable $exception) {
                    $lock->release();
                    Cache::put($cacheKey, array_merge(Cache::get($cacheKey, []), [
                        'status' => 'failed',
                        'error' => 'Не удалось запустить дублирование.',
                    ]), now()->addMinutes(10));
                    throw $exception;
                }

                $this->duplicationStarted = true;

                $this->dispatch('duplication-started');

                Notification::make()
                    ->title("Дублирование запущено: {$count} товаров, городов: ".count($targetCityIds))
                    ->success()
                    ->send();
            });
    }

    /**
     * Получить прогресс дублирования для polling.
     */
    public function getDuplicationProgress(): ?array
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        return Cache::get(ProductDuplicationService::cacheKey($user->id));
    }

    /**
     * Сбросить статус дублирования.
     */
    public function clearDuplicationProgress(): void
    {
        $user = Auth::user();
        if ($user && (Cache::get(ProductDuplicationService::cacheKey($user->id))['status'] ?? null) !== 'in_progress') {
            Cache::forget(ProductDuplicationService::cacheKey($user->id));
        }
        $this->duplicationStarted = false;
    }
}
