<?php

namespace App\Filament\Resources\Stores\Schemas;

use App\Filament\Pages\OrderSettings;
use App\Filament\Resources\Stores\Pages\EditStore;
use App\Filament\Resources\Stores\Pages\ViewStore;
use App\Models\OrderSetting;
use App\Models\Store;
use App\Enums\VatCode;
use App\Services\TelegramService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Size;
use Livewire\Component;

class StoreForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Магазин')
                    ->tabs([
                        Tab::make('Основное')
                            ->icon('heroicon-o-building-storefront')
                            ->schema([
                                Select::make('city_id')
                                    ->label('Город')
                                    ->relationship('city', 'name')
                                    ->required()
                                    ->preload()
                                    ->searchable(),
                                TextInput::make('address')
                                    ->label('Адрес полный')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('phone')
                                    ->label('Телефон магазина')
                                    ->mask('+7 (999) 999-99-99')
                                    ->placeholder('+7 (___) ___-__-__'),
                                TextInput::make('email')
                                    ->label('E-mail магазина')
                                    ->email(),
                                TextInput::make('yandex_metrika_counter_id')
                                    ->label('Номер счетчика Метрики')
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(9007199254740991),
                                TextInput::make('whatsapp_url')
                                    ->label('WhatsApp магазина')
                                    ->url()
                                    ->placeholder('https://wa.me/...'),
                                TextInput::make('telegram_chat_url')
                                    ->label('Telegram-чат магазина')
                                    ->url()
                                    ->placeholder('https://t.me/...'),
                                TextInput::make('telegram_channel_url')
                                    ->label('Telegram канал')
                                    ->url()
                                    ->placeholder('https://t.me/...'),
                                TextInput::make('max_chat_url')
                                    ->label('Max-чат')
                                    ->url(),
                                TextInput::make('max_group_url')
                                    ->label('Max группа')
                                    ->url(),
                                TextInput::make('instagram_url')
                                    ->label('Instagram страница')
                                    ->url()
                                    ->placeholder('https://instagram.com/...'),
                                TextInput::make('vk_url')
                                    ->label('VK группа')
                                    ->url()
                                    ->placeholder('https://vk.com/...'),

                                TextInput::make('sort_order')
                                    ->label('Порядок сортировки')
                                    ->numeric()
                                    ->default(0),

                                Textarea::make('working_hours')
                                    ->label('График работы')
                                    ->rows(3)
                                    ->placeholder('Пн-Пт: 9:00 - 21:00, Сб-Вс: 10:00 - 20:00')
                                    ->columnSpanFull(),

                                Toggle::make('is_active')
                                    ->label('Активен')
                                    ->default(true)
                                    ->visible(fn () => auth()->user()?->hasRole('super_admin')),
                            ])
                            ->columns(2),

                        Tab::make('Координаты')
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                TextInput::make('latitude')
                                    ->label('Широта')
                                    ->numeric()
                                    ->step(0.0000001),
                                TextInput::make('longitude')
                                    ->label('Долгота')
                                    ->numeric()
                                    ->step(0.0000001),
                                TextInput::make('yandex_maps_url')
                                    ->label('Ссылка на Яндекс Карты')
                                    ->helperText('Не обязательно. Не используется нигде.')
                                    ->url()
                                    ->columnSpanFull(),
                                Textarea::make('yandex_maps_code')
                                    ->label('Код Яндекс Карты')
                                    ->helperText('Не обязательно. Не используется нигде.')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Tab::make('Доставка')
                            ->icon('heroicon-o-truck')
                            ->schema([
                                Toggle::make('pickup_disabled')
                                    ->label('Отключить самовывоз')
                                    ->default(false)
                                    ->columnSpanFull(),
                                TextInput::make('min_delivery_time_minutes')
                                    ->label('Мин. кол-во времени до ближайшей доставки')
                                    ->numeric()
                                    ->minValue(0)
                                    ->suffix('мин')
                                    ->columnSpanFull()
                                    ->helperText('Задаёт минимальный запас времени до ближайшего доступного периода доставки'),
                                Section::make('Ночная доставка')
                                    ->description('В указанный период доставка всегда платная')
                                    ->schema([
                                        TimePicker::make('night_delivery_from')
                                            ->label('Начало ночного периода')
                                            ->seconds(false)
                                            ->placeholder('22:00'),
                                        TimePicker::make('night_delivery_to')
                                            ->label('Конец ночного периода')
                                            ->seconds(false)
                                            ->placeholder('08:00'),
                                    ])
                                    ->columns(2)
                                    ->collapsed()
                                    ->collapsible(),
                                Section::make('Блокировка бесплатной доставки')
                                    ->description('Добавьте даты в формате дд.мм.гггг, в которые не будет доступна бесплатная доставка ни при каких условиях.')
                                    ->schema([
                                        Repeater::make('free_delivery_blocked_dates')
                                            ->label('Добавьте даты, в которых заблокировать бесплатную доставку')
                                            ->schema([
                                                DatePicker::make('date')
                                                    ->label('Дата')
                                                    ->required()
                                                    ->native(false)
                                                    ->displayFormat('d.m.Y'),
                                            ])
                                            ->columns(1)
                                            ->defaultItems(0)
                                            ->addActionLabel('Добавить дату')
                                            ->collapsed()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => filled($state['date'] ?? null)
                                                ? \Illuminate\Support\Carbon::parse($state['date'])->format('d.m.Y')
                                                : null),
                                    ])->collapsible()->collapsed(),
                                Section::make('Периоды доставки')
                                    ->schema([
                                        Repeater::make('deliveryPeriods')
                                            ->label('Периоды доставок в рамках суток')
                                            ->relationship()
                                            ->schema([
                                                TextInput::make('time_range')
                                                    ->label('Время доставки')
                                                    ->required()
                                                    ->placeholder('09:00 - 12:00')
                                                    ->live(onBlur: true),
                                                TextInput::make('sort_order')
                                                    ->label('Порядок')
                                                    ->numeric()
                                                    ->default(0),
                                                TextInput::make('order_limit')
                                                    ->label('Лимит заказов')
                                                    ->integer()
                                                    ->minValue(1)
                                                    ->maxValue(2147483647)
                                                    ->dehydrateStateUsing(fn ($state) => filled($state) ? (int) $state : null)
                                                    ->placeholder('Без ограничения'),
                                            ])
                                            ->columns(['md' => 3])
                                            ->reorderable()
                                            ->collapsible()
                                            ->collapsed()
                                            ->itemLabel(fn(array $state): ?string => $state['time_range'] ?? null)
                                            ->defaultItems(0)
                                            ->addActionLabel('Добавить период'),
                                    ])->collapsible()->collapsed(),
                                Section::make('Зоны доставки')
                                    ->schema([
                                        Repeater::make('deliveryZones')
                                            ->label('Добавьте зоны доставок вашего магазина')
                                            ->relationship()
                                            ->schema([
                                                TextInput::make('name')
                                                    ->label('Название зоны')
                                                    ->required()
                                                    ->live(onBlur: true),
                                                Textarea::make('polygon_coordinates')
                                                    ->label('Координаты полигона')
                                                    ->rows(5)
                                                    ->helperText('Вставьте GeoJSON Feature/FeatureCollection из Яндекс Карт — координаты перевернутся автоматически. Или массив [[lat,lng],...]')
                                                    ->formatStateUsing(function ($state) {
                                                        if (is_array($state)) {
                                                            return json_encode($state, JSON_UNESCAPED_UNICODE);
                                                        }
                                                        return $state;
                                                    })
                                                    ->dehydrateStateUsing(function ($state) {
                                                        if (empty($state)) {
                                                            return null;
                                                        }
                                                        // Если это уже массив [lat,lng], возвращаем как есть
                                                        if (is_array($state)) {
                                                            return $state;
                                                        }
                                                        // Пытаемся декодировать JSON
                                                        $decoded = json_decode($state, true);
                                                        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                                                            return null;
                                                        }

                                                        // Яндекс GeoJSON FeatureCollection — берём первый Polygon
                                                        if (isset($decoded['type']) && $decoded['type'] === 'FeatureCollection') {
                                                            foreach ($decoded['features'] as $feature) {
                                                                if (isset($feature['geometry']['type']) && $feature['geometry']['type'] === 'Polygon') {
                                                                    $decoded = $feature;
                                                                    break;
                                                                }
                                                            }
                                                        }

                                                        // Яндекс GeoJSON Feature с Polygon — конвертируем [lng,lat] → [lat,lng]
                                                        if (isset($decoded['type']) && $decoded['type'] === 'Feature'
                                                            && isset($decoded['geometry']['type']) && $decoded['geometry']['type'] === 'Polygon'
                                                            && isset($decoded['geometry']['coordinates'][0])) {
                                                            return array_map(
                                                                fn($point) => [$point[1], $point[0]],
                                                                $decoded['geometry']['coordinates'][0]
                                                            );
                                                        }

                                                        // Обычный массив координат [[lat,lng],...] — возвращаем как есть
                                                        if (isset($decoded[0]) && is_array($decoded[0])) {
                                                            return $decoded;
                                                        }

                                                        return null;
                                                    }),
                                                TextInput::make('delivery_cost')
                                                    ->label('Стоимость доставки')
                                                    ->numeric()
                                                    ->prefix('₽')
                                                    ->default(0),
                                                TextInput::make('night_delivery_cost')
                                                    ->label('Стоимость ночной доставки')
                                                    ->helperText('Применяется в период ночной доставки. Если не заполнено — используется обычная стоимость.')
                                                    ->numeric()
                                                    ->prefix('₽'),
                                                TextInput::make('min_free_delivery_amount')
                                                    ->label('Мин. сумма бесплатной доставки')
                                                    ->numeric()
                                                    ->prefix('₽'),
//                                                TextInput::make('sort_order')
//                                                    ->label('Порядок')
//                                                    ->numeric()
//                                                    ->default(0),
                                            ])
                                            ->columns(2)
                                            ->reorderable()
                                            ->collapsible()
                                            ->collapsed()
                                            ->itemLabel(fn(array $state): ?string =>
                                                isset($state['name']) && $state['name'] !== ''
                                                    ? $state['name'] . ' — ' . (isset($state['delivery_cost']) && $state['delivery_cost'] !== '' ? '₽' . $state['delivery_cost'] : '₽0')
                                                    : null
                                            )
                                            ->defaultItems(0)
                                            ->addActionLabel('Добавить зону'),
                                    ])->collapsible()->collapsed(),
                            ]),

                        Tab::make('Юр. лицо')
                            ->icon('heroicon-o-briefcase')
                            ->schema([
                                TextInput::make('legal_name')
                                    ->label('Название')
                                    ->maxLength(255),
                                TextInput::make('inn')
                                    ->label('ИНН')
                                    ->maxLength(12)
                                    ->tel()
                                    ->telRegex('/^[0-9]+$/')
                                    ->helperText('Только цифры, до 12 символов'),
                                TextInput::make('ogrn')
                                    ->label('ОГРН')
                                    ->maxLength(15)
                                    ->tel()
                                    ->telRegex('/^[0-9]+$/')
                                    ->helperText('Только цифры, до 15 символов'),
                                TextInput::make('legal_address')
                                    ->label('Юр. адрес')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Tab::make('Платежи')
                            ->icon('heroicon-o-credit-card')
                            ->schema([
                                Toggle::make('orders_blocked')
                                    ->label('Блокировка заказов')
                                    ->default(false),
                                Toggle::make('payment_online')
                                    ->label('Оплата онлайн')
                                    ->default(true),
                                Toggle::make('payment_on_delivery')
                                    ->label('Оплата при получении')
                                    ->hidden()
                                    ->default(true),
                                Select::make('vat_code')
                                    ->label('Ставка НДС')
                                    ->options(VatCode::options())
                                    ->placeholder('Выберите ставку НДС'),
                                Select::make('sno')
                                    ->label('Система налогообложения')
                                    ->options([
                                        'osn' => 'ОСН',
                                        'usn_income' => 'УСН (доход)',
                                        'usn_income_outcome' => 'УСН (доход-расход)',
                                        'esn' => 'ЕСХН',
                                        'patent' => 'Патент',
                                    ])
                                    ->default('usn_income_outcome')
                                    ->placeholder('Выберите систему налогообложения')
                                    ->helperText('Поле обязательно, если подключаете ЭВОТОР!'),

                                // ЮКасса
                                Section::make('ЮКасса')
                                    ->schema([
                                        Group::make([
                                            TextInput::make('yookassa_shop_id')
                                                ->label('ShopID YooKassa')
                                                ->numeric(),
                                            TextInput::make('yookassa_secret_key')
                                                ->label('Secret Key YooKassa')
                                                ->placeholder(fn (?Store $record): ?string => filled($record?->yookassa_secret_key) ? 'Ключ сохранён' : null)
                                                ->disabled(fn (?Store $record, Component $livewire): bool => filled($record?->yookassa_secret_key)
                                                    && ! ($livewire instanceof EditStore && $livewire->isYooKassaSecretKeyUnlocked())),
                                            Group::make([
                                                TextInput::make('yookassa_secret_key_pin')
                                                    ->label('PIN для редактирования ключа')
                                                    ->password()
                                                    ->inputMode('numeric')
                                                    ->dehydrated(false),
                                                Actions::make([
                                                    Action::make('unlock_yookassa_secret_key')
                                                        ->label('Разблокировать')
                                                        ->icon('heroicon-o-lock-open')
                                                        ->button()
                                                        ->action(fn (EditStore $livewire) => $livewire->unlockYooKassaSecretKey()),
                                                ])->key('yookassa_pin_actions'),
                                            ])->visible(fn (Component $livewire): bool => $livewire instanceof EditStore
                                                && filled($livewire->getRecord()->yookassa_secret_key)
                                                && ! $livewire->isYooKassaSecretKeyUnlocked()),
                                        ]),
                                        Placeholder::make('yookassa_webhook_url')
                                            ->label('Callback URL для вебхука')
                                            ->content(fn () => url('/api/v1/yookassa/webhook'))
                                            ->extraAttributes(['x-on:click' => 'navigator.clipboard.writeText(\'' . url('/api/v1/yookassa/webhook') . '\'); $tooltip(\'Скопировано!\', { timeout: 1500 })', 'style' => 'cursor: pointer;'])
                                            ->helperText('Нажмите, чтобы скопировать. Укажите этот URL в настройках вебхуков ЮКассы.'),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull()
                                    ->collapsible(),

                                // Yandex Pay
                                Section::make('Яндекс Пэй (Сплит)')
                                    ->schema([
                                        Toggle::make('yandex_pay_enabled')
                                            ->label('Включить Яндекс Пэй (Сплит)')
                                            ->default(false)
                                            ->columnSpanFull(),
                                        TextInput::make('yandex_pay_merchant_id')
                                            ->label('Merchant ID')
                                            ->placeholder('UUID мерчанта из личного кабинета Яндекс Пэй'),
                                        TextInput::make('yandex_pay_api_key')
                                            ->label('API Ключ (Merchant API Key)')
                                            ->password()
                                            ->revealable(),
                                        TextInput::make('yandex_pay_min_amount')
                                            ->label('Мин. сумма заказа для Сплит (₽)')
                                            ->numeric()
                                            ->placeholder('Например: 1000')
                                            ->helperText('Минимальная сумма заказа (или товара), при которой будет предложен Сплит')
                                            ->columnSpanFull(),
                                        Placeholder::make('yandex_pay_webhook_url')
                                            ->label('Callback URL для консоли Яндекс Пэй')
                                            ->content(fn () => url('/api/v1/yandex-pay'))
                                            ->columnSpanFull()
                                            ->extraAttributes(['x-on:click' => 'navigator.clipboard.writeText(\'' . url('/api/v1/yandex-pay') . '\'); $tooltip(\'Скопировано!\', { timeout: 1500 })', 'style' => 'cursor: pointer;'])
                                            ->helperText('Нажмите, чтобы скопировать. Яндекс автоматически добавит /v1/webhook к этому URL.'),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull()
                                    ->collapsible(),

                                // Эвотор
                                Section::make('Эвотор (онлайн-касса)')
                                    ->icon('heroicon-o-receipt-percent')
                                    ->schema([
                                        Toggle::make('evotor_enabled')
                                            ->label('Включить пробитие чеков в Evotor')
                                            ->default(false)
                                            ->columnSpanFull(),

                                        TextInput::make('evotor_login')
                                            ->label('Логин для API Evotor')
                                            ->placeholder('Из настроек интеграции'),

                                        TextInput::make('evotor_password')
                                            ->label('Пароль для API Evotor')
                                            ->password()
                                            ->revealable(),

                                        TextInput::make('evotor_group_id')
                                            ->label('ID Группы ККТ')
                                            ->placeholder('Из личного кабинета Evotor'),

                                        TextInput::make('evotor_token')
                                            ->label('Токен доступа API кассы (автоматический)')
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->helperText('Система заполнит это поле сама. Действителен 24 часа.'),
                                    ])
                                    ->columns(2)
                                    ->collapsible()
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Tab::make('Telegram')
                            ->icon('heroicon-o-chat-bubble-left-ellipsis')
                            ->schema([
                                Section::make('Как получить Chat ID')
                                    ->schema([
                                        Placeholder::make('telegram_instruction')
                                            ->label('')
                                            ->content(function (): \Illuminate\Support\HtmlString {
                                                $canAccessToken = OrderSettings::canAccess();
                                                $token = $canAccessToken ? OrderSetting::query()->value('telegram_bot_token') : null;
                                                $link = $canAccessToken
                                                    ? 'Укажите токен @pionflo_notify_bot в настройках заказов.'
                                                    : 'Попросите администратора с доступом к настройкам заказов получить Chat ID.';

                                                if (is_string($token) && preg_match('/^8804752358:[A-Za-z0-9_-]+$/D', $token)) {
                                                    $url = e("https://api.telegram.org/bot{$token}/getUpdates");
                                                    $link = '<a href="'.$url.'" target="_blank" rel="noopener noreferrer" style="color:#cf0025; font-size:12px;">Открыть поиск Chat ID</a>';
                                                }

                                                return new \Illuminate\Support\HtmlString('
                                        <div style="padding:16px 18px; background:#f9fafb; border:1px solid #e5e7eb; border-radius:10px; font-size:13px; color:#374151; line-height:1.6;">
                                            <div style="display:flex; flex-direction:column; gap:10px;">
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#cf0025; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">1</span>
                                                    <span>Создайте группу в Telegram и добавьте туда нужных сотрудников</span>
                                                </div>
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#cf0025; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">2</span>
                                                    <span>Добавьте в группу бота <strong>@pionflo_notify_bot</strong></span>
                                                </div>
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#cf0025; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">3</span>
                                                    <span>Выдайте боту права <strong>администратора</strong> и разрешите доступ к сообщениям</span>
                                                </div>
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#cf0025; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">4</span>
                                                    <span>'.$link.'</span>
                                                </div>
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#f59e0b; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">5</span>
                                                    <span style="color:#b45309; font-weight:600;">Обновите страницу в браузере (F5)</span>
                                                </div>
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#cf0025; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">6</span>
                                                    <span>Отправьте в группу любое сообщение — например: <em>«Казань»</em></span>
                                                </div>
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#f59e0b; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">7</span>
                                                    <span style="color:#b45309; font-weight:600;">Снова обновите страницу (F5)</span>
                                                </div>
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#cf0025; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">8</span>
                                                    <span>Найдите ваше сообщение в ответе, скопируйте значение <code style="background:#e5e7eb; padding:1px 5px; border-radius:4px; font-size:11px;">chat → id</code><br><span style="color:#6b7280;">Пример: <code style="background:#e5e7eb; padding:1px 5px; border-radius:4px; font-size:11px;">-10024242211</code></span></span>
                                                </div>
                                                <div style="display:flex; gap:12px; align-items:flex-start;">
                                                    <span style="flex-shrink:0; width:22px; height:22px; background:#cf0025; color:#fff; border-radius:50%; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center;">9</span>
                                                    <span>Вставьте Chat ID в поле справа и сохраните</span>
                                                </div>
                                            </div>
                                        </div>
                                    ');
                                            }),
                                    ]),
                                Section::make('Telegram Chat ID')
                                    ->schema([
                                        TextInput::make('telegram_chat_id')
                                            ->label('Chat ID')
                                            ->placeholder('-10024242211')
                                            ->helperText('Числовой ID чата, обычно начинается с минуса')
                                            ->columnSpanFull(),
                                        Toggle::make('notify_order_created')
                                            ->label('Получать уведомление о создании заказа')
                                            ->helperText('Отправлять Telegram-уведомление при создании заказа (до оплаты)')
                                            ->default(false)
                                            ->columnSpanFull(),
                                    ])
                                    ->footerActions([
                                        Action::make('send_test_telegram')
                                            ->hidden(fn (Component $livewire): bool => $livewire instanceof ViewStore)
                                            ->label('Отправить тестовое сообщение')
                                            ->icon('heroicon-o-paper-airplane')
                                            ->size(Size::Small)
                                            ->action(function ($livewire) {
                                                $chatId = data_get($livewire->data, 'telegram_chat_id');

                                                if (!$chatId) {
                                                    Notification::make()
                                                        ->warning()
                                                        ->title('Chat ID не указан')
                                                        ->body('Введите Telegram Chat ID и сохраните форму перед отправкой теста')
                                                        ->send();
                                                    return;
                                                }

                                                $telegramService = app(TelegramService::class);
                                                $success = $telegramService->sendMessage(
                                                    $chatId,
                                                    "🧪 <b>Тестовое сообщение</b>\n\nЕсли вы видите это — бот настроен правильно! ✅"
                                                );

                                                if ($success) {
                                                    Notification::make()
                                                        ->success()
                                                        ->title('Сообщение отправлено')
                                                        ->body('Проверьте Telegram-чат')
                                                        ->send();
                                                } else {
                                                    Notification::make()
                                                        ->danger()
                                                        ->title('Ошибка отправки')
                                                        ->body('Проверьте Chat ID и убедитесь, что бот добавлен в чат с правами администратора')
                                                        ->send();
                                                }
                                            }),
                                    ])
                                    ->footerActionsAlignment(Alignment::End),
                            ])
                            ->columns(2),

                        Tab::make('Бег. строка')
                            ->icon('heroicon-o-megaphone')
                            ->schema([
                                Toggle::make('marquee_active')
                                    ->label('Активировать бегущую строчку')
                                    ->default(false),
                                TextInput::make('marquee_text')
                                    ->label('Текст бегущей строки')
                                    ->maxLength(255),
                                TextInput::make('marquee_link')
                                    ->label('Ссылка бегущей строки')
                                    ->placeholder('/products/123 или /categories/roses')
                                    ->helperText('Внутренняя ссылка для перехода при клике на бегущую строку (например: /products/123, /categories/roses)')
                                    ->maxLength(500),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
