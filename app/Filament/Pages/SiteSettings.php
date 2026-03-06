<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\YandexYmlService;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\Artisan;

class SiteSettings extends Page implements HasForms
{
    use InteractsWithForms;
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'Общие настройки';
    protected static ?string $title = 'Общие настройки сайта';
    protected static string|\UnitEnum|null $navigationGroup = 'Настройки';
    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public int $ymlFilesRefreshKey = 0;

    public function mount(): void
    {
        $settings = SiteSetting::first();

        if (!$settings) {
            $settings = SiteSetting::create([]);
        }

        $this->form->fill($settings->toArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Настройки')
                    ->tabs([
                        Tab::make('Общие настройки')
                            ->icon('heroicon-o-globe-alt')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('site_brand')
                                            ->label('Бренд сайта')
                                            ->placeholder('Название вашего сайта')
                                            ->maxLength(255),
                                        TextInput::make('site_domain')
                                            ->label('Домен сайта')
                                            ->placeholder('example.com')
                                            ->url()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2),

                                Section::make('Деплой')
                                    ->description('Обновление кода из репозитория')
                                    ->icon('heroicon-o-arrow-down-tray')
                                    ->schema([])
                                    ->footer([
                                        Action::make('git_pull')
                                            ->label('git pull origin main')
                                            ->icon('heroicon-o-arrow-path')
                                            ->color('warning')
                                            ->size(Size::Large)
                                            ->requiresConfirmation()
                                            ->modalHeading('Обновить код из репозитория?')
                                            ->modalDescription('Будет выполнена команда git pull origin main. Убедитесь, что на сервере нет незакоммиченных изменений.')
                                            ->modalSubmitActionLabel('Да, обновить')
                                            ->action(fn () => $this->gitPull()),
                                    ])
                                    ->footerActionsAlignment(\Filament\Support\Enums\Alignment::Start),
                            ]),

                        Tab::make('Внешний вид')
                            ->icon('heroicon-o-paint-brush')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        FileUpload::make('logo_path')
                                            ->label('Логотип')
                                            ->image()
                                            ->directory('site-settings')
                                            ->visibility('public')
                                            ->disk('public')
                                            ->maxSize(3048)
                                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/svg+xml'])
                                            ->helperText('Рекомендуемый формат: PNG, SVG. Максимальный размер: 2MB'),
                                        FileUpload::make('favicon_path')
                                            ->label('Favicon')
                                            ->image()
                                            ->directory('site-settings')
                                            ->visibility('public')
                                            ->disk('public')
                                            ->maxSize(2048)
                                            ->helperText('Рекомендуемый формат: ICO, PNG, SVG. Размер: 32x32px или больше'),
                                        ColorPicker::make('primary_color')
                                            ->label('Акцентный цвет сайта')
                                            ->helperText('Основной цвет вашего бренда'),
                                        ColorPicker::make('secondary_color')
                                            ->label('Вторичный цвет сайта')
                                            ->helperText('Дополнительный цвет для акцентов'),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('Настройки почты')
                            ->icon('heroicon-o-envelope')
                            ->schema([
                                Section::make('SMTP сервер')
                                    ->schema([
                                        TextInput::make('smtp_host')
                                            ->label('SMTP сервер')
                                            ->placeholder('smtp.example.com')
                                            ->maxLength(255),
                                        TextInput::make('smtp_port')
                                            ->label('SMTP порт')
                                            ->numeric()
                                            ->placeholder('587')
                                            ->minValue(1)
                                            ->maxValue(65535),
                                        TextInput::make('smtp_username')
                                            ->label('SMTP логин')
                                            ->placeholder('user@example.com')
                                            ->maxLength(255),
                                        TextInput::make('smtp_password')
                                            ->label('SMTP пароль')
                                            ->password()
                                            ->revealable()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2),
                                Section::make('Отправитель')
                                    ->schema([
                                        TextInput::make('smtp_from_email')
                                            ->label('Email отправителя')
                                            ->placeholder('noreply@example.com')
                                            ->email()
                                            ->maxLength(255)
                                            ->helperText('Email, который будет указан как отправитель писем'),
                                        TextInput::make('smtp_from_name')
                                            ->label('Имя отправителя')
                                            ->placeholder('Название магазина')
                                            ->maxLength(255)
                                            ->helperText('Имя, которое будет отображаться как отправитель'),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('SEO настройки')
                            ->icon('heroicon-o-magnifying-glass')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('home_title')
                                            ->label('Title главной страницы')
                                            ->placeholder('Заголовок для поисковых систем')
                                            ->maxLength(255)
                                            ->helperText('Рекомендуемая длина: 50-60 символов'),
                                        Textarea::make('home_description')
                                            ->label('Description главной страницы')
                                            ->placeholder('Описание для поисковых систем')
                                            ->rows(3)
                                            ->maxLength(500)
                                            ->helperText('Рекомендуемая длина: 150-160 символов')
                                            ->columnSpanFull(),
                                        Textarea::make('yandex_metrika_code')
                                            ->label('Код Яндекс Метрики')
                                            ->placeholder('<!-- Yandex.Metrika counter -->...')
                                            ->rows(5)
                                            ->helperText('Вставьте полный код счетчика Яндекс.Метрики')
                                            ->columnSpanFull(),
                                        Textarea::make('custom_head_scripts')
                                            ->label('Прочие скрипты в <head>')
                                            ->placeholder('<script>...</script>')
                                            ->rows(5)
                                            ->helperText('Дополнительные скрипты, которые будут добавлены в <head>')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('YML генератор')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make('Генерация YML-файлов')
                                    ->description('Генератор создает XML-файлы в формате YML для каждого активного города.')
                                    ->schema([
                                        Toggle::make('yml_clean_before_generate')
                                            ->label('Удалять старые файлы перед генерацией')
                                            ->default(false)
                                            ->inline(false),
                                    ])
                                    ->footer([
                                        Action::make('generate_yml')
                                            ->label('Сгенерировать YML-файлы')
                                            ->icon('heroicon-o-arrow-path')
                                            ->color('success')
                                            ->size(Size::Large)
                                            ->action(fn () => $this->generateYml()),
                                    ])
                                    ->footerActionsAlignment(\Filament\Support\Enums\Alignment::Start),

                                Section::make('Сгенерированные файлы')
                                    ->description('Список доступных YML-файлов для загрузки')
                                    ->schema(function () {
                                        // Используем $ymlFilesRefreshKey для триггера обновления
                                        $this->ymlFilesRefreshKey;
                                        return $this->getYmlFilesComponents();
                                    })
                                    ->collapsible()
                                    ->collapsed(false)
                                    ->hidden(function () {
                                        $this->ymlFilesRefreshKey;
                                        return empty(app(YandexYmlService::class)->getAvailableFeeds());
                                    }),
                            ]),
                    ])
                    ->columnSpanFull()
                    ->persistTabInQueryString(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $settings = SiteSetting::first();

        if (!$settings) {
            $settings = SiteSetting::create($data);
        } else {
            $settings->update($data);
        }

        Notification::make()
            ->success()
            ->title('Настройки сохранены')
            ->body('Общие настройки сайта успешно обновлены.')
            ->send();
    }

    /**
     * Git pull origin main
     */
    public function gitPull(): void
    {
        try {
            $projectRoot = base_path();
            $output = [];
            $exitCode = 0;

            exec("git -C {$projectRoot} -c safe.directory={$projectRoot} pull origin main 2>&1", $output, $exitCode);

            $outputText = implode("\n", $output);

            if ($exitCode === 0) {
                Notification::make()
                    ->success()
                    ->title('Git pull выполнен успешно')
                    ->body($outputText ?: 'Already up to date.')
                    ->duration(8000)
                    ->send();
            } else {
                Notification::make()
                    ->danger()
                    ->title('Ошибка git pull')
                    ->body($outputText)
                    ->persistent()
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Ошибка выполнения команды')
                ->body($e->getMessage())
                ->persistent()
                ->send();
        }
    }

    /**
     * Генерация YML-файлов
     */
    public function generateYml(): void
    {
        try {
            $data = $this->form->getState();
            $cleanOption = $data['yml_clean_before_generate'] ?? false;

            // Вызываем сервис напрямую
            $ymlService = app(YandexYmlService::class);

            if ($cleanOption) {
                $ymlService->cleanOldFeeds();
            }

            $results = $ymlService->generateAllCityFeeds();

            $successCount = count(array_filter($results));
            $failCount = count($results) - $successCount;

            // Получаем информацию о сгенерированных файлах
            $feeds = $ymlService->getAvailableFeeds();
            $count = count($feeds);

            if ($failCount === 0) {
                Notification::make()
                    ->success()
                    ->title('YML-файлы сгенерированы')
                    ->body("Успешно создано файлов: {$count}")
                    ->send();
            } else {
                Notification::make()
                    ->warning()
                    ->title('Генерация завершена с ошибками')
                    ->body("Успешно: {$successCount}, Ошибок: {$failCount}")
                    ->send();
            }

            // Инкрементируем ключ для обновления списка файлов
            $this->ymlFilesRefreshKey++;

        } catch (\Exception $e) {
            \Log::error('YML generation error: ' . $e->getMessage());

            Notification::make()
                ->danger()
                ->title('Ошибка генерации')
                ->body('Произошла ошибка: ' . $e->getMessage())
                ->send();
        }
    }

    /**
     * Получить компоненты для отображения списка YML-файлов
     */
    protected function getYmlFilesComponents(): array
    {
        $ymlService = app(YandexYmlService::class);
        $feeds = $ymlService->getAvailableFeeds();

        if (empty($feeds)) {
            return [];
        }

        $components = [];

        foreach ($feeds as $feed) {
            $size = round($feed['size'] / 1024, 2);
            $date = date('d.m.Y H:i', $feed['updated_at']);

            $components[] = Section::make($feed['filename'])
                ->description("Обновлен: {$date} | Размер: {$size} KB")
                ->headerActions([
                    Action::make('open_' . md5($feed['filename']))
                        ->label('Открыть')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url($feed['full_url'], shouldOpenInNewTab: true)
                        ->color('primary'),
                ]);
        }

        return $components;
    }
}
