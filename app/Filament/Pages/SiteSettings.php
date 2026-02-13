<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\YandexYmlService;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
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
                                Section::make('Генерация YML-файлов для Яндекс.Маркета')
                                    ->description('Создание XML-фидов для размещения товаров в Яндекс.Маркете и Яндекс.Директе')
                                    ->schema([
                                        Toggle::make('yml_clean_before_generate')
                                            ->label('Удалять старые файлы перед генерацией')
                                            ->helperText('Если включено, старые YML-файлы будут удалены перед созданием новых')
                                            ->default(false)
                                            ->live(),

                                        Placeholder::make('yml_actions')
                                            ->label('')
                                            ->content(fn () => view('filament.components.yml-generator-actions'))
                                            ->columnSpanFull(),

                                        Placeholder::make('yml_files')
                                            ->label('Сгенерированные файлы')
                                            ->content(fn () => $this->getYmlFilesContent())
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(1),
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
     * Генерация YML-файлов
     */
    public function generateYml(): void
    {
        try {
            $data = $this->form->getState();
            $cleanOption = $data['yml_clean_before_generate'] ?? false;

            // Запускаем команду генерации
            $exitCode = Artisan::call('app:generate-yandex-yml', [
                '--clean' => $cleanOption,
            ]);

            if ($exitCode === 0) {
                Notification::make()
                    ->success()
                    ->title('YML-файлы сгенерированы')
                    ->body('Файлы для Яндекс.Маркета успешно созданы')
                    ->send();
            } else {
                Notification::make()
                    ->warning()
                    ->title('Генерация завершена с ошибками')
                    ->body('Проверьте логи для получения подробной информации')
                    ->send();
            }

            // Обновляем страницу для отображения новых файлов
            $this->dispatch('$refresh');
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Ошибка генерации')
                ->body('Произошла ошибка: ' . $e->getMessage())
                ->send();
        }
    }

    /**
     * Получить HTML-контент со списком YML-файлов
     */
    protected function getYmlFilesContent(): string
    {
        $ymlService = app(YandexYmlService::class);
        $feeds = $ymlService->getAvailableFeeds();

        if (empty($feeds)) {
            return '<div class="text-sm text-gray-500 dark:text-gray-400">
                        <p>Файлы еще не сгенерированы. Нажмите кнопку "Сгенерировать YML-файлы" выше.</p>
                    </div>';
        }

        $html = '<div class="space-y-3">';

        foreach ($feeds as $feed) {
            $size = round($feed['size'] / 1024, 2);
            $date = date('d.m.Y H:i', $feed['updated_at']);

            $html .= '
                <div class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <span class="font-medium text-gray-900 dark:text-gray-100">' . htmlspecialchars($feed['filename']) . '</span>
                            </div>
                            <div class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span>Обновлен: ' . $date . '</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                    </svg>
                                    <span>Размер: ' . $size . ' KB</span>
                                </div>
                            </div>
                        </div>
                        <div class="ml-4">
                            <a href="' . htmlspecialchars($feed['full_url']) . '"
                               target="_blank"
                               class="inline-flex items-center gap-2 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                </svg>
                                Открыть
                            </a>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                            </svg>
                            <code class="text-xs bg-gray-100 dark:bg-gray-900 px-2 py-1 rounded">' . htmlspecialchars($feed['full_url']) . '</code>
                        </div>
                    </div>
                </div>
            ';
        }

        $html .= '</div>';

        return $html;
    }
}
