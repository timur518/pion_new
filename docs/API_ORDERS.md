# API Документация - Заказы и Промокоды

## Оглавление

- [Базовая информация](#базовая-информация)
  - [Базовый URL](#базовый-url)
  - [Аутентификация](#аутентификация)
- [Endpoints для заказов](#endpoints-для-заказов)
  - [1. Получить список заказов](#1-получить-список-заказов)
  - [2. Получить детальную информацию о заказе](#2-получить-детальную-информацию-о-заказе)
  - [3. Рассчитать стоимость доставки](#3-рассчитать-стоимость-доставки)
  - [4. Создать заказ](#4-создать-заказ)
  - [5. Webhook для YooKassa](#5-webhook-для-yookassa)
- [Endpoints для промокодов](#endpoints-для-промокодов)
  - [7. Валидация промокода](#7-валидация-промокода)
- [Справочная информация](#справочная-информация)
  - [Статусы заказа](#статусы-заказа)
  - [Статусы оплаты](#статусы-оплаты)
  - [Типы оплаты](#типы-оплаты)
  - [Типы доставки](#типы-доставки)
  - [Типы промокодов](#типы-промокодов)
  - [UTM-метки и источник](#utm-метки-и-источник)
- [Интеграция с YooKassa](#интеграция-с-yookassa)
- [Примеры использования](#примеры-использования)

---

## Базовая информация

### Базовый URL
```
http://your-domain.com/api/v1
```

### Аутентификация

Все endpoints требуют токен аутентификации в заголовке (кроме webhook и валидации промокода):
```
Authorization: Bearer {token}
```

---

## Endpoints для заказов

### 1. Получить список заказов

**GET** `/orders`

Получить все заказы текущего пользователя.

**Заголовки:**
```
Authorization: Bearer {token}
```

**Ответ (200):**
```json
{
  "orders": [
    {
      "id": 1,
      "order_number": "12345",
      "status": "new",
      "status_label": "Новый",
      "payment_type": "on_delivery",
      "payment_type_label": "При получении",
      "payment_status": "pending",
      "payment_status_label": "Ожидает оплаты",
      "payment_id": null,
      "payment_url": null,
      "promo_code": null,
      "courier": null,
      "user_id": 1,
      "customer_phone": "+79991234567",
      "is_anonymous": false,
      "user": {
        "id": 1,
        "name": "Иван Иванов",
        "email": "ivan@example.com",
        "phone": "+79991234567"
      },
      "recipient_name": "Петр Петров",
      "recipient_phone": "+79991111111",
      "recipient_social": null,
      "city_id": 1,
      "city": {
        "id": 1,
        "name": "Белгород"
      },
      "delivery_type": "delivery",
      "delivery_type_label": "Доставка",
      "delivery_address": "ул. Ленина, д. 10, кв. 25",
      "delivery_date": "2025-12-25",
      "delivery_time": "14:00-16:00",
      "subtotal": 10000.00,
      "discount": 0.00,
      "total": 10000.00,
      "items": [
        {
          "id": 1,
          "product_id": 1,
          "product_name": "Букет из розовых роз",
          "quantity": 2,
          "price": 5000.00,
          "total": 10000.00,
          "product": {
            "id": 1,
            "name": "Букет из розовых роз",
            "description": "<p>Красивый пышный букет из розовых роз</p>",
            "price": 7500.00,
            "sale_price": 5000.00,
            "width": 45,
            "height": 55,
            "is_active": true,
            "images": [
              {
                "id": 1,
                "url": "http://example.com/storage/products/image.jpg",
                "sort_order": 0
              }
            ]
          }
        }
      ],
      "created_at": "2025-12-24T12:00:00.000000Z",
      "updated_at": "2025-12-24T12:00:00.000000Z"
    }
  ]
}
```

---

### 2. Получить детальную информацию о заказе

**GET** `/orders/{id}`

Получить подробную информацию о конкретном заказе.

**Заголовки:**
```
Authorization: Bearer {token}
```

**Ответ (200):**
```json
{
    "order": {
        "id": 1,
        "order_number": "12345",
        "status": "new",
        "status_label": "Новый",
        "payment_type": "on_delivery",
        "payment_type_label": "При получении",
        "payment_status": "pending",
        "payment_status_label": "Ожидает оплаты",
        "payment_id": null,
        "payment_url": null,
        "promo_code": null,
        "courier": null,
        "user_id": 1,
        "customer_phone": "+79991234567",
        "is_anonymous": false,
        "user": {
            "id": 1,
            "name": "Иван Иванов",
            "email": "ivan@example.com",
            "phone": "+79991234567"
        },
        "recipient_name": "Петр Петров",
        "recipient_phone": "+79991111111",
        "recipient_social": null,
        "city_id": 1,
        "city": {
            "id": 1,
            "name": "Белгород"
        }
    }
}
```

**Ошибка (403):**
```json
{
  "message": "Доступ запрещен"
}
```

---

### 3. Рассчитать стоимость доставки

**Endpoint:** `POST /delivery/calculate`

**Описание:** Рассчитывает стоимость доставки по координатам адреса. Определяет зону доставки, в которую попадает адрес, и возвращает стоимость доставки с учетом минимальной суммы для бесплатной доставки.

**Параметры тела запроса:**
- `store_id` (integer, required) - ID магазина
- `latitude` (float, required) - широта адреса доставки (от -90 до 90)
- `longitude` (float, required) - долгота адреса доставки (от -180 до 180)
- `subtotal` (float, required) - сумма заказа (для расчета бесплатной доставки)

**Пример запроса:**
```bash
curl -X POST http://127.0.0.1:8000/api/v1/delivery/calculate \
  -H "Content-Type: application/json" \
  -d '{
    "store_id": 1,
    "latitude": 55.7558,
    "longitude": 37.6173,
    "subtotal": 2500.00
  }'
```

**Пример успешного ответа:**
```json
{
  "success": true,
  "data": {
    "zone_id": 1,
    "zone_name": "Центр",
    "delivery_cost": 500.00,
    "is_free": false,
    "min_free_delivery_amount": 3000.00,
    "message": "До бесплатной доставки не хватает 500.00 ₽"
  },
  "message": null
}
```

**Пример ответа с бесплатной доставкой:**
```json
{
  "success": true,
  "data": {
    "zone_id": 1,
    "zone_name": "Центр",
    "delivery_cost": 0,
    "is_free": true,
    "min_free_delivery_amount": 3000.00,
    "message": null
  },
  "message": null
}
```

**Пример ответа, когда адрес вне зон доставки:**
```json
{
  "success": false,
  "data": null,
  "message": "К сожалению, доставка по указанному адресу недоступна"
}
```

**Поля ответа:**
- `success` (boolean) - статус выполнения запроса
- `data` (object|null) - данные о доставке (null если адрес вне зон доставки)
    - `zone_id` (integer) - ID зоны доставки
    - `zone_name` (string) - название зоны доставки
    - `delivery_cost` (float) - стоимость доставки (0 если бесплатная)
    - `is_free` (boolean) - бесплатная ли доставка
    - `min_free_delivery_amount` (float|null) - минимальная сумма для бесплатной доставки
    - `message` (string|null) - информационное сообщение (например, сколько не хватает до бесплатной доставки)
- `message` (string|null) - сообщение об ошибке (если success = false)

**Коды ответа:**
- `200 OK` - успешный расчет стоимости доставки
- `404 Not Found` - адрес находится вне зон доставки
- `422 Unprocessable Entity` - ошибка валидации параметров

**Применение:**
Этот endpoint используется в процессе оформления заказа:
- После того, как пользователь выбрал адрес доставки (через DaData получены координаты)
- Для отображения стоимости доставки в корзине/чекауте
- Для информирования пользователя о возможности бесплатной доставки
- Для валидации адреса перед созданием заказа

**Примечание:**
- Координаты адреса должны быть получены через DaData API при выборе адреса
- Расчет производится с помощью алгоритма Ray Casting для определения точки внутри полигона
- Если адрес попадает в несколько зон, выбирается первая по порядку сортировки (sort_order)

---

### 4. Создать заказ

**POST** `/orders`

Создать новый заказ.

**Заголовки:**
```
Authorization: Bearer {token}
```

**Тело запроса:**
```json
{
  "payment_type": "on_delivery",
  "promo_code": "SUMMER2025",
  "is_anonymous": false,
  "recipient_name": "Петр Петров",
  "recipient_phone": "+79991111111",
  "recipient_social": "https://vk.com/petr",
  "city_id": 1,
  "delivery_type": "delivery",
  "delivery_address": "ул. Ленина, д. 10, кв. 25",
  "delivery_latitude": 50.5951,
  "delivery_longitude": 36.5872,
  "delivery_date": "2025-12-25",
  "delivery_time": "14:00-16:00",
  "utm_source": "google",
  "utm_medium": "cpc",
  "utm_campaign": "spring_sale",
  "utm_content": "banner_1",
  "utm_term": "flowers",
  "from": "landing_page",
  "items": [
    {
      "product_id": 1,
      "quantity": 2
    },
    {
      "product_id": 2,
      "quantity": 1
    }
  ]
}
```

**Обязательные поля:**
- `payment_type` - тип оплаты (`on_delivery` или `online`)
- `city_id` - ID города
- `delivery_type` - тип доставки (`delivery` или `pickup`)
- `delivery_address` - адрес доставки (обязателен если `delivery_type` = `delivery`)
- `delivery_date` - дата доставки (не может быть в прошлом)
- `delivery_time` - время доставки
- `items` - массив товаров (минимум 1 товар)
- `items.*.product_id` - ID товара
- `items.*.quantity` - количество (минимум 1)

**Опциональные поля:**
- `promo_code` - промокод
- `is_anonymous` - анонимный заказ (по умолчанию `false`)
- `recipient_name` - ФИО получателя
- `recipient_phone` - телефон получателя
- `recipient_social` - ссылка на соц-сеть получателя
- `delivery_latitude` - широта адреса доставки (от -90 до 90) - **обязательна для доставки**, кроме случая "Уточнить у получателя"
- `delivery_longitude` - долгота адреса доставки (от -180 до 180) - **обязательна для доставки**, кроме случая "Уточнить у получателя"
- `utm_source` - UTM-метка источника (максимум 255 символов)
- `utm_medium` - UTM-метка канала (максимум 255 символов)
- `utm_campaign` - UTM-метка кампании (максимум 255 символов)
- `utm_content` - UTM-метка содержания (максимум 255 символов)
- `utm_term` - UTM-метка ключевого слова (максимум 255 символов)
- `from` - источник заказа (максимум 255 символов)

**Важно о координатах:**
- Координаты (`delivery_latitude`, `delivery_longitude`) **обязательны** для типа доставки `delivery`
- Координаты **не требуются**, если `delivery_address` = `"Уточнить у получателя"`
- Координаты используются для автоматического расчета стоимости доставки
- Координаты должны быть получены через DaData API при выборе адреса на фронтенде

**Логика расчета стоимости доставки:**
1. Если `delivery_type` = `pickup` - стоимость доставки = 0
2. Если `delivery_type` = `delivery` и `delivery_address` = `"Уточнить у получателя"` - стоимость доставки = 0 (будет уточнена позже)
3. Если `delivery_type` = `delivery` и указан конкретный адрес:
   - Система находит активный магазин в выбранном городе
   - По координатам определяет зону доставки
   - Рассчитывает стоимость доставки с учетом минимальной суммы для бесплатной доставки
   - Если адрес вне зон доставки - возвращает ошибку 422

**Логика применения цен:**
- Система автоматически применяет актуальные цены товаров на момент создания заказа
- Если у товара есть `sale_price` (скидочная цена) - используется она
- Если скидочной цены нет - используется обычная `price`
- Если в админ-панели активировано массовое изменение цен:
  - Процент изменения применяется **одновременно** к базовой цене (`price`) и к скидочной цене (`sale_price`)
  - Обе цены изменяются на один и тот же процент
  - Массовое изменение может применяться ко всем товарам или только к выбранным категориям
  - Пример: товар с `price=1000` и `sale_price=800` при изменении на +10% станет `price=1100` и `sale_price=880`

**Ответ (201) - Оплата при получении:**
```json
{
  "message": "Заказ создан успешно",
  "order": {
    "id": 1,
    "order_number": "12345",
    "status": "new",
    "status_label": "Новый",
    "payment_type": "on_delivery",
    "payment_type_label": "При получении",
    "payment_status": "pending",
    "payment_status_label": "Ожидает оплаты",
    "payment_id": null,
    "payment_url": null,
    "promo_code": "SUMMER2025",
    "user_id": 1,
    "customer_phone": "+79991234567",
    "is_anonymous": false,
    "recipient_name": "Петр Петров",
    "recipient_phone": "+79991111111",
    "recipient_social": "https://vk.com/petr",
    "city_id": 1,
    "delivery_type": "delivery",
    "delivery_type_label": "Доставка",
    "delivery_address": "ул. Ленина, д. 10, кв. 25",
    "delivery_date": "2025-12-25",
    "delivery_time": "14:00-16:00",
    "subtotal": 10000.00,
    "discount": 1500.00,
    "delivery_cost": 500.00,
    "delivery_zone_id": 1,
    "total": 9000.00,
    "utm_source": "google",
    "utm_medium": "cpc",
    "utm_campaign": "spring_sale",
    "utm_content": "banner_1",
    "utm_term": "flowers",
    "from": "landing_page",
    "items": [...],
    "city": {...},
    "user": {...},
    "created_at": "2025-12-24T12:00:00.000000Z",
    "updated_at": "2025-12-24T12:00:00.000000Z"
  }
}
```

**Ответ (201) - Онлайн оплата:**
```json
{
  "message": "Заказ создан. Ожидается интеграция с YooKassa для получения ссылки на оплату.",
  "order": {
    "id": 1,
    "order_number": "12345",
    "status": "new",
    "payment_type": "online",
    "payment_status": "pending",
    "payment_url": null,
    "subtotal": 10000.00,
    "discount": 0.00,
    "delivery_cost": 500.00,
    "delivery_zone_id": 1,
    "total": 10500.00
  },
  "payment_url": null
}
```

**Примечание:** После интеграции с YooKassa, поле `payment_url` будет содержать ссылку на страницу оплаты.

**Ошибка (422) - Валидация:**
```json
{
  "message": "Ошибка валидации",
  "errors": {
    "items": ["Добавьте хотя бы один товар"],
    "delivery_date": ["Дата доставки не может быть в прошлом"],
    "delivery_latitude": ["Координаты адреса обязательны"]
  }
}
```

**Ошибка (422) - Невалидный промокод:**
```json
{
  "message": "Промокод не найден"
}
```

**Ошибка (422) - Адрес вне зон доставки:**
```json
{
  "message": "К сожалению, доставка по указанному адресу недоступна"
}
```

**Ошибка (422) - Координаты не указаны:**
```json
{
  "message": "Координаты адреса обязательны для расчета стоимости доставки"
}
```

**Ошибка (404) - Магазин не найден:**
```json
{
  "message": "Магазин в выбранном городе не найден"
}
```

**Ошибка (500) - Внутренняя ошибка сервера:**
```json
{
  "message": "Ошибка при создании заказа",
  "error": "Детали ошибки"
}
```

**Детальное описание процесса создания заказа:**

1. **Валидация входных данных** - проверка всех обязательных полей
2. **Генерация номера заказа** - уникальный номер формата `YYYYMMDD-XXXX`
3. **Расчет стоимости товаров:**
   - Загрузка товаров из базы данных
   - Применение актуальных цен (sale_price или price)
   - Применение массового изменения цен (если активировано в админ-панели)
   - Расчет subtotal (сумма всех товаров)
4. **Применение промокода (если указан):**
   - Валидация промокода (существование, активность, срок действия, лимит использований)
   - Расчет скидки (процентная или фиксированная)
   - Ограничение скидки (итоговая сумма не может быть меньше 1 рубля)
5. **Расчет стоимости доставки:**
   - Для самовывоза (`pickup`) - стоимость = 0
   - Для адреса "Уточнить у получателя" - стоимость = 0
   - Для обычной доставки:
     - Поиск активного магазина в выбранном городе
     - Определение зоны доставки по координатам
     - Расчет стоимости с учетом минимальной суммы для бесплатной доставки
6. **Расчет итоговой суммы:** `total = subtotal - discount + delivery_cost`
7. **Создание заказа в базе данных** (в транзакции)
8. **Создание позиций заказа** (items)
9. **Увеличение счетчика использований промокода** (если применялся)
10. **Отправка уведомления в Telegram** (асинхронно)
11. **Возврат ответа клиенту**

**Важные особенности:**
- Все операции выполняются в транзакции базы данных
- При любой ошибке происходит откат (rollback) всех изменений
- Цены фиксируются на момент создания заказа
- Промокод применяется только к сумме товаров (subtotal), не к доставке
- Стоимость доставки добавляется после применения промокода

---

### 5. Webhook для YooKassa

**POST** `/webhook/yookassa`

Обработка уведомлений от YooKassa о статусе платежа.

**Без аутентификации** (публичный endpoint, защищен проверкой IP YooKassa)

**Тело запроса:**
Формат определяется YooKassa API. Подробнее: https://yookassa.ru/developers/using-api/webhooks

**Ответ (200):**
```json
{
  "status": "ok"
}
```

**Примечание:**
- Этот endpoint является заготовкой для будущей интеграции с YooKassa
- Требуется настройка webhook URL в личном кабинете YooKassa
- Рекомендуется добавить проверку IP-адресов YooKassa для безопасности

---

## Endpoints для промокодов

### 6. Валидация промокода

**POST** `/promo-codes/validate`

Валидация промокода и расчет скидки для корзины. Этот endpoint используется фронтендом для отображения скидки пользователю **до** создания заказа.

**Без аутентификации** (публичный endpoint)

**Тело запроса:**
```json
{
  "code": "SUMMER2025",
  "items": [
    {
      "product_id": 1,
      "quantity": 2
    },
    {
      "product_id": 2,
      "quantity": 1
    }
  ]
}
```

**Обязательные поля:**
- `code` - код промокода (строка, максимум 50 символов)
- `items` - массив товаров в корзине (минимум 1 товар)
- `items.*.product_id` - ID товара
- `items.*.quantity` - количество (минимум 1)

**Ответ (200) - Промокод валиден:**
```json
{
  "valid": true,
  "promo_code": {
    "code": "SUMMER2025",
    "discount_type": "percentage",
    "discount_value": 15
  },
  "calculation": {
    "subtotal": 10000.00,
    "discount": 1500.00,
    "total": 8500.00
  }
}
```

**Ответ (200) - Фиксированная скидка:**
```json
{
  "valid": true,
  "promo_code": {
    "code": "FIXED500",
    "discount_type": "fixed",
    "discount_value": 500
  },
  "calculation": {
    "subtotal": 5000.00,
    "discount": 500.00,
    "total": 4500.00
  }
}
```

**Ответ (422) - Промокод невалиден:**
```json
{
  "valid": false,
  "message": "Промокод не найден"
}
```

**Возможные сообщения об ошибках:**
- `Промокод не найден` - промокод не существует в базе
- `Промокод неактивен` - промокод отключен администратором
- `Промокод еще не действует` - дата начала действия в будущем
- `Срок действия промокода истек` - дата окончания в прошлом
- `Промокод исчерпан` - достигнут лимит использований
- `Промокод настроен некорректно` - не указана скидка

**Примечание:**
- Расчет на фронтенде используется **только для отображения**
- Реальный расчет и применение промокода происходит при создании заказа на бэкенде
- Это сделано для безопасности (фронтенд можно взломать)

---

## Справочная информация

### Статусы заказа

- `new` - Новый
- `processing` - В обработке
- `assembling` - Собирается
- `awaiting_delivery` - Ожидает доставку
- `delivering` - Доставляется
- `completed` - Завершен
- `cancelled` - Отменен

## Статусы оплаты

- `pending` - Ожидает оплаты
- `succeeded` - Оплачен
- `cancelled` - Отменен

## Типы оплаты

- `on_delivery` - При получении
- `online` - Онлайн оплата

## Типы доставки

- `delivery` - Доставка
- `pickup` - Самовывоз

### Типы промокодов

**По типу скидки:**
- `percentage` - Процентная скидка (например, 15%)
- `fixed` - Фиксированная скидка в рублях (например, 500 руб)

**Настройки промокода (в Filament админ-панели):**
- `code` - Уникальный код промокода (только английские буквы, цифры, дефис и подчёркивание)
- `discount_amount` - Фиксированная скидка в рублях (приоритет выше)
- `discount_percent` - Процентная скидка (0-100%)
- `usage_limit` - Лимит использований (null = неограниченно)
- `usage_count` - Счетчик использований (автоматически увеличивается)
- `valid_from` - Дата начала действия (опционально)
- `valid_until` - Дата окончания действия (опционально)
- `is_active` - Активность промокода

**Приоритет скидок:**
1. Если указана `discount_amount` - применяется фиксированная скидка
2. Если указана только `discount_percent` - применяется процентная скидка
3. Должна быть указана хотя бы одна из двух скидок

**Логика применения:**
- Промокод валидируется при создании заказа на бэкенде
- **Минимальная сумма заказа - 1 рубль** (требование законодательства и платежных систем)
- Скидка автоматически ограничивается так, чтобы итоговая сумма была не меньше 1 рубля
- Счетчик использований увеличивается только после успешного создания заказа
- Один промокод на заказ

### UTM-метки и источник

API поддерживает передачу UTM-меток и источника заказа для аналитики и отслеживания эффективности рекламных кампаний.

**Доступные поля:**
- `utm_source` - источник трафика (например, `google`, `yandex`, `vk`, `instagram`)
- `utm_medium` - канал маркетинга (например, `cpc`, `email`, `social`, `organic`)
- `utm_campaign` - название рекламной кампании (например, `spring_sale`, `black_friday`)
- `utm_content` - вариант объявления или контента (например, `banner_1`, `text_ad_2`)
- `utm_term` - ключевое слово для платного поиска (например, `flowers`, `bouquet`)
- `from` - произвольный источник заказа (например, `landing_page`, `mobile_app`, `telegram_bot`)

**Особенности:**
- Все поля опциональны (nullable)
- Максимальная длина каждого поля - 255 символов
- Поля сохраняются в заказе и доступны в админ-панели и через API
- Используются для аналитики эффективности маркетинговых каналов
- Не влияют на расчет стоимости заказа

**Пример использования:**
```json
{
  "utm_source": "google",
  "utm_medium": "cpc",
  "utm_campaign": "spring_sale_2025",
  "utm_content": "banner_roses",
  "utm_term": "купить розы",
  "from": "landing_page"
}
```

**Типичные сценарии:**

1. **Контекстная реклама Google Ads:**
   - `utm_source`: `google`
   - `utm_medium`: `cpc`
   - `utm_campaign`: название кампании
   - `utm_term`: ключевое слово

2. **Социальные сети:**
   - `utm_source`: `vk` / `instagram` / `telegram`
   - `utm_medium`: `social`
   - `utm_campaign`: название акции
   - `utm_content`: вариант поста

3. **Email-рассылка:**
   - `utm_source`: `newsletter`
   - `utm_medium`: `email`
   - `utm_campaign`: тема рассылки

4. **Органический трафик:**
   - `utm_source`: `google` / `yandex`
   - `utm_medium`: `organic`

---

## Примеры использования

### Создание заказа с доставкой

```bash
curl -X POST http://your-domain.com/api/v1/orders \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {your-token}" \
  -d '{
    "payment_type": "on_delivery",
    "recipient_name": "Петр Петров",
    "recipient_phone": "+79991111111",
    "city_id": 1,
    "delivery_type": "delivery",
    "delivery_address": "ул. Ленина, д. 10, кв. 25",
    "delivery_latitude": 50.5951,
    "delivery_longitude": 36.5872,
    "delivery_date": "2025-12-25",
    "delivery_time": "14:00-16:00",
    "utm_source": "google",
    "utm_medium": "cpc",
    "utm_campaign": "spring_sale",
    "utm_content": "banner_1",
    "utm_term": "flowers",
    "from": "landing_page",
    "items": [
      {
        "product_id": 1,
        "quantity": 2
      }
    ]
  }'
```

### Создание заказа с адресом "Уточнить у получателя"

```bash
curl -X POST http://your-domain.com/api/v1/orders \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {your-token}" \
  -d '{
    "payment_type": "on_delivery",
    "recipient_name": "Петр Петров",
    "recipient_phone": "+79991111111",
    "city_id": 1,
    "delivery_type": "delivery",
    "delivery_address": "Уточнить у получателя",
    "delivery_date": "2025-12-25",
    "delivery_time": "14:00-16:00",
    "items": [
      {
        "product_id": 1,
        "quantity": 2
      }
    ]
  }'
```

**Примечание:** При использовании адреса "Уточнить у получателя" координаты не требуются, стоимость доставки будет 0.

### Создание заказа с самовывозом и онлайн оплатой

```bash
curl -X POST http://your-domain.com/api/v1/orders \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {your-token}" \
  -d '{
    "payment_type": "online",
    "city_id": 1,
    "delivery_type": "pickup",
    "delivery_date": "2025-12-26",
    "delivery_time": "10:00-12:00",
    "items": [
      {
        "product_id": 1,
        "quantity": 1
      }
    ]
  }'
```

**Примечание:** При самовывозе (`pickup`) координаты и адрес доставки не требуются, стоимость доставки = 0.

### Валидация промокода перед созданием заказа

```bash
curl -X POST http://your-domain.com/api/v1/promo-codes/validate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "code": "SUMMER2025",
    "items": [
      {
        "product_id": 1,
        "quantity": 2
      }
    ]
  }'
```

**Ответ:**
```json
{
  "valid": true,
  "promo_code": {
    "code": "SUMMER2025",
    "discount_type": "percentage",
    "discount_value": 15
  },
  "calculation": {
    "subtotal": 10000.00,
    "discount": 1500.00,
    "total": 8500.00
  }
}
```

### Создание заказа с промокодом

```bash
curl -X POST http://your-domain.com/api/v1/orders \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {your-token}" \
  -d '{
    "payment_type": "on_delivery",
    "promo_code": "SUMMER2025",
    "recipient_name": "Петр Петров",
    "recipient_phone": "+79991111111",
    "city_id": 1,
    "delivery_type": "delivery",
    "delivery_address": "ул. Ленина, д. 10, кв. 25",
    "delivery_latitude": 50.5951,
    "delivery_longitude": 36.5872,
    "delivery_date": "2025-12-25",
    "delivery_time": "14:00-16:00",
    "items": [
      {
        "product_id": 1,
        "quantity": 2
      }
    ]
  }'
```

**Примечание:** Промокод валидируется на бэкенде при создании заказа. Скидка применяется к `subtotal` (сумме товаров без доставки).

### Пример с промокодом, превышающим сумму заказа

Если промокод дает скидку больше стоимости заказа, итоговая сумма будет 1 рубль:

```bash
curl -X POST http://your-domain.com/api/v1/promo-codes/validate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "code": "MEGA10000",
    "items": [
      {
        "product_id": 1,
        "quantity": 1
      }
    ]
  }'
```

**Ответ (товар стоит 5000 руб, промокод на 10000 руб):**
```json
{
  "valid": true,
  "promo_code": {
    "code": "MEGA10000",
    "discount_type": "fixed",
    "discount_value": 10000
  },
  "calculation": {
    "subtotal": 5000.00,
    "discount": 4999.00,
    "total": 1.00
  }
}
```

**Обратите внимание:** Скидка автоматически ограничена до 4999 руб, чтобы итоговая сумма была минимум 1 рубль.

