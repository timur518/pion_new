<?php

namespace App\Support\Logger;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;

class ActivityDiffTranslator
{
    /**
     * Маппинг названий полей БД → русские названия.
     */
    protected static array $fieldLabels = [
        // Order
        'order_number' => 'Номер заказа',
        'status' => 'Статус',
        'payment_type' => 'Тип оплаты',
        'payment_status' => 'Статус оплаты',
        'payment_id' => 'ID платежа',
        'payment_url' => 'Ссылка на оплату',
        'promo_code' => 'Промокод',
        'courier' => 'Курьер',
        'user_id' => 'ID пользователя',
        'customer_phone' => 'Телефон клиента',
        'is_anonymous' => 'Анонимный заказ',
        'recipient_name' => 'Имя получателя',
        'recipient_phone' => 'Телефон получателя',
        'recipient_social' => 'Соцсеть получателя',
        'city_id' => 'Город',
        'store_id' => 'Магазин',
        'delivery_type' => 'Тип доставки',
        'delivery_address' => 'Адрес доставки',
        'delivery_date' => 'Дата доставки',
        'delivery_time' => 'Время доставки',
        'comment' => 'Комментарий',
        'subtotal' => 'Сумма товаров',
        'discount' => 'Скидка',
        'delivery_cost' => 'Стоимость доставки',
        'delivery_zone_id' => 'Зона доставки',
        'total' => 'Итого',
        'card_text' => 'Текст открытки',
        'utm_source' => 'UTM Source',
        'utm_medium' => 'UTM Medium',
        'utm_campaign' => 'UTM Campaign',
        'utm_content' => 'UTM Content',
        'utm_term' => 'UTM Term',
        'from' => 'Источник',

        // User
        'name' => 'Название',
        'email' => 'Email',
        'phone' => 'Телефон',
        'password' => 'Пароль',
        'yandex_id' => 'Yandex ID',

        // Product
        'description' => 'Описание',
        'price' => 'Цена',
        'sale_price' => 'Цена со скидкой',
        'width' => 'Ширина',
        'height' => 'Высота',
        'sort_order' => 'Порядок сортировки',
        'is_active' => 'Активен',
        'source_product_id' => 'ID исходного товара',

        // PromoCode
        'code' => 'Код промокода',
        'usage_limit' => 'Количество использований',
        'usage_count' => 'Использовано',
        'discount_amount' => 'Скидка в рублях',
        'discount_percent' => 'Скидка в процентах',
        'minimum_cart_amount' => 'Минимальная сумма корзины',
        'is_single_use' => 'Одноразовый',
        'exclude_sale_products' => 'Исключить товары со скидкой',
        'valid_from' => 'Начало срока действия',
        'valid_until' => 'Конец срока действия',
        'delivery_date_from' => 'Дата доставки от',
        'delivery_date_to' => 'Дата доставки до',
        'super_admin_only_edit' => 'Редактирование доступно только для главного админа',

        // Category
        'image' => 'Изображение',
        'menu_image' => 'Картинка в меню',
        'slug' => 'Slug',

        // City
        'region' => 'Регион',
        'latitude' => 'Широта',
        'longitude' => 'Долгота',

        // Store
        'address' => 'Адрес',
        'whatsapp_url' => 'WhatsApp',
        'telegram_chat_url' => 'Telegram чат',
        'telegram_channel_url' => 'Telegram канал',
        'telegram_chat_id' => 'Telegram Chat ID',
        'instagram_url' => 'Instagram',
        'vk_url' => 'VK',
        'max_chat_url' => 'MAX чат',
        'max_group_url' => 'MAX группа',
        'working_hours' => 'Часы работы',
        'min_delivery_time_minutes' => 'Мин. время до доставки, мин',
        'legal_name' => 'Юр. название',
        'inn' => 'ИНН',
        'ogrn' => 'ОГРН',
        'legal_address' => 'Юр. адрес',
        'night_delivery_from' => 'Ночная доставка с',
        'night_delivery_to' => 'Ночная доставка до',
        'free_delivery_blocked_dates' => 'Блокировка бесплатной доставки',
        'orders_blocked' => 'Заказы заблокированы',
        'payment_on_delivery' => 'Оплата при получении',
        'payment_online' => 'Онлайн оплата',
        'notify_order_created' => 'Уведомления о заказах',
        'yandex_maps_url' => 'Яндекс Карты URL',
        'yandex_maps_code' => 'Яндекс Карты код',
        'vat_code' => 'Код НДС',
        'marquee_active' => 'Бегущая строка',
        'marquee_text' => 'Текст бег. строки',
        'marquee_link' => 'Ссылка бег. строки',

        // Tag
        'color' => 'Цвет',
        'is_occasion' => 'Повод',

        // Article
        'title' => 'Заголовок',
        'content' => 'Содержание',

        // Address
        'apartment' => 'Квартира',
        'entrance' => 'Подъезд',
        'floor' => 'Этаж',
        'intercom' => 'Домофон',
        'is_default' => 'По умолчанию',

        // DeliveryZone
        'polygon_coordinates' => 'Координаты зоны',
        'min_free_delivery_amount' => 'Мин. сумма бесп. доставки',
        'night_delivery_cost' => 'Стоимость ночной доставки',

        // Common
        'created_at' => 'Дата создания',
        'updated_at' => 'Дата обновления',
        'deleted_at' => 'Дата удаления',
        'email_verified_at' => 'Email подтверждён',
        'remember_token' => 'Токен',
        'level' => 'Уровень',
        'channel' => 'Канал',
        'source' => 'Источник',
        'context' => 'Контекст',
        'body' => 'Тело ответа',
        'error_code' => 'Код ошибки',
        'error_description' => 'Описание ошибки',
    ];

    /**
     * Enum-маппинги: поле → enum-класс.
     */
    protected static array $enumFields = [
        'status' => OrderStatus::class,
        'payment_type' => PaymentType::class,
        'payment_status' => PaymentStatus::class,
        'delivery_type' => DeliveryType::class,
    ];

    /**
     * Булевы поля — для перевода true/false.
     */
    protected static array $booleanFields = [
        'is_active', 'is_anonymous', 'is_default', 'is_occasion',
        'orders_blocked', 'payment_on_delivery', 'payment_online',
        'notify_order_created', 'marquee_active',
        'is_single_use', 'exclude_sale_products', 'super_admin_only_edit',
    ];

    /**
     * Перевести имя поля: status → Статус (status)
     */
    public static function translateField(string $field): string
    {
        $label = static::labelForPath($field);

        if ($label) {
            return "{$label}";
        }

        return $field;
    }

    public static function translatePropertyPath(string $field): string
    {
        if (! str_contains($field, '.')) {
            return static::translateField($field);
        }

        $parts = explode('.', $field);
        $root = array_shift($parts);
        $leaf = array_pop($parts);

        if ($root === 'context' && $leaf) {
            $rootLabel = static::$fieldLabels[$root] ?? $root;
            $leafLabel = static::$fieldLabels[$leaf] ?? $leaf;

            return $rootLabel . ' / ' . $leafLabel;
        }

        return static::translateField($field);
    }

    protected static function labelForPath(string $field): ?string
    {
        $leaf = str_contains($field, '.') ? \Illuminate\Support\Str::afterLast($field, '.') : $field;

        return static::$fieldLabels[$leaf] ?? null;
    }

    /**
     * Перевести значение поля, если это enum или boolean.
     * Возвращает "Русский лейбл (original)" или оригинал, если перевода нет.
     */
    public static function translateValue(string $field, string $display): string
    {
        // Определяем «листовое» имя поля
        $leaf = str_contains($field, '.') ? \Illuminate\Support\Str::afterLast($field, '.') : $field;

        // Булевы поля
        if (in_array($leaf, static::$booleanFields, true)) {
            return match (strtolower($display)) {
                'true', '1' => 'Да', // (true)
                'false', '0' => 'Нет', // (false)
                default => $display,
            };
        }

        // Enum-поля
        if (isset(static::$enumFields[$leaf])) {
            $enumClass = static::$enumFields[$leaf];
            $enumCase = $enumClass::tryFrom($display);
            if ($enumCase) {
                return $enumCase->label(); // . " ({$display})"
            }
        }

        return $display;
    }

    /**
     * Маппинг моделей на русские названия.
     */
    protected static array $modelLabels = [
        'Product' => 'Товар',
        'Order' => 'Заказ',
        'User' => 'Пользователь',
        'Category' => 'Категория',
        'City' => 'Город',
        'Store' => 'Магазин',
        'Tag' => 'Тег',
        'Article' => 'Статья',
        'Address' => 'Адрес',
        'Delivery Zone' => 'Зона доставки',
        'Delivery Period' => 'Период доставки',
        'Ingredient' => 'Ингредиент',
        'Banner' => 'Баннер',
        'Promo Code' => 'Промокод',
        'Site Setting' => 'Настройка сайта',
        'Role' => 'Роль',
        'Permission' => 'Разрешение',
    ];

    /**
     * Маппинг событий на русские названия.
     */
    protected static array $eventLabels = [
        'Created' => 'Создан',
        'Updated' => 'Изменен',
        'Deleted' => 'Удален',
        'Restored' => 'Восстановлен',
        'Force Deleted' => 'Удален навсегда',
        'Replicated' => 'Скопирован',
        'Login' => 'Вход',
        'Logout' => 'Выход',
        'Failed Login' => 'Неудачный вход',
        'Lockout' => 'Блокировка',
        'Password Reset' => 'Сброс пароля',
        'Two Factor Recovery' => 'Двухфакторное восстановление',
        'Debug' => 'Отладка',
        'Info' => 'Информация',
        'Notice' => 'Уведомление',
        'Warning' => 'Предупреждение',
        'Error' => 'Ошибка',
        'Critical' => 'Критическая ошибка',
        'Alert' => 'Тревога',
        'Emergency' => 'Авария',
    ];

    /**
     * Перевести название события.
     */
    public static function translateEvent(?string $event): string
    {
        if (!$event) {
            return '-';
        }

        return static::$eventLabels[$event] ?? $event;
    }

    /**
     * Перевести название модели (class_basename → русский).
     */
    public static function translateModel(?string $className): string
    {
        if (!$className) {
            return '-';
        }

        // headline превращает "DeliveryZone" → "Delivery Zone"
        $headline = \Illuminate\Support\Str::of($className)->afterLast('\\')->headline()->toString();

        return static::$modelLabels[$headline] ?? $headline;
    }

    /**
     * Перевести описание активности.
     * "Product Updated by Челны" → "Товар Изменен"
     */
    public static function translateDescription(string $description): string
    {
        if (preg_match('/^(.+?)\s+(logged in|logged out)$/i', trim($description), $matches)) {
            $name = $matches[1];
            $action = strtolower($matches[2]);

            return match ($action) {
                'logged in' => "{$name} — Вход",
                'logged out' => "{$name} — Выход",
                default => $description,
            };
        }

        // Разбираем паттерн: "{Model} {Event} by {User}" или "{Model} {Event}"
        $byUser = null;
        $mainPart = $description;

        if (preg_match('/^(.+?) by (.+)$/', $description, $matches)) {
            $mainPart = $matches[1];
            $byUser = $matches[2];
        }

        // Ищем модель и событие в mainPart
        $translated = $mainPart;
        foreach (static::$eventLabels as $enEvent => $ruEvent) {
            if (str_ends_with($mainPart, ' ' . $enEvent)) {
                $modelPart = substr($mainPart, 0, -strlen(' ' . $enEvent));
                $ruModel = static::$modelLabels[$modelPart] ?? $modelPart;
                $translated = "{$ruModel} — {$ruEvent}";
                break;
            }
        }

//        if ($byUser) {
//            $translated .= " (польз: {$byUser})";
//        }

        return $translated;
    }
}
