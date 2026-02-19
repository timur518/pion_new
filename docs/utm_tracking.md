# UTM Tracking - Документация

## Описание

Система автоматического отслеживания UTM-меток для аналитики маркетинговых кампаний.

## Как это работает

### 1. Автоматическое сохранение UTM-меток

Когда пользователь переходит на сайт по ссылке с UTM-метками, они автоматически сохраняются в cookies на **90 дней**.

**Пример ссылки:**
```
https://yoursite.com/?utm_source=google&utm_medium=cpc&utm_campaign=spring_sale&utm_content=banner_1&utm_term=flowers&from=landing_page
```

**Поддерживаемые параметры:**
- `utm_source` - источник трафика (google, yandex, vk, instagram)
- `utm_medium` - канал маркетинга (cpc, email, social, organic)
- `utm_campaign` - название рекламной кампании (spring_sale, black_friday)
- `utm_content` - вариант объявления или контента (banner_1, text_ad_2)
- `utm_term` - ключевое слово для платного поиска (flowers, bouquet)
- `from` - произвольный источник заказа (landing_page, mobile_app, telegram_bot)

### 2. Передача UTM-меток в заказ

При оформлении заказа UTM-метки автоматически извлекаются из cookies и отправляются в API вместе с данными заказа.

### 3. Хранение в базе данных

UTM-метки сохраняются в таблице `orders` и доступны:
- В админ-панели Filament (раздел "UTM-метки и источник")
- Через API (в ответе при получении заказа)

## Технические детали

### Файлы

1. **`resources/react/api/utils/utmManager.ts`** - утилита для работы с UTM-метками
   - `extractUtmFromUrl()` - извлечение UTM из URL
   - `saveUtmToCookies()` - сохранение в cookies
   - `getUtmFromCookies()` - чтение из cookies
   - `trackUtm()` - автоматическое отслеживание

2. **`resources/react/hooks/useUtmTracking.ts`** - хук для автоматического отслеживания
   - Вызывается в `App.tsx`
   - Срабатывает при загрузке любой страницы

3. **`resources/react/contexts/ModalsContext.tsx`** - передача UTM в API
   - Извлекает UTM из cookies при создании заказа
   - Добавляет их в объект `orderData`

### Cookies

**Имена cookies:**
- `utm_utm_source`
- `utm_utm_medium`
- `utm_utm_campaign`
- `utm_utm_content`
- `utm_utm_term`
- `utm_from`

**Параметры:**
- Срок жизни: 90 дней
- Path: `/`
- SameSite: `Lax`

### API

**Поля в запросе создания заказа (POST /api/v1/orders):**
```json
{
  "utm_source": "google",
  "utm_medium": "cpc",
  "utm_campaign": "spring_sale",
  "utm_content": "banner_1",
  "utm_term": "flowers",
  "from": "landing_page",
  ...
}
```

Все поля опциональные (nullable).

## Примеры использования

### Контекстная реклама Google Ads
```
https://yoursite.com/?utm_source=google&utm_medium=cpc&utm_campaign=spring_2025&utm_term=купить+цветы
```

### Социальные сети
```
https://yoursite.com/?utm_source=instagram&utm_medium=social&utm_campaign=march_promo&utm_content=story_1
```

### Email-рассылка
```
https://yoursite.com/?utm_source=newsletter&utm_medium=email&utm_campaign=weekly_digest
```

### Органический трафик
```
https://yoursite.com/?utm_source=yandex&utm_medium=organic
```

## Отладка

В консоли браузера при сохранении UTM-меток выводится сообщение:
```
[UTM Tracker] UTM-метки сохранены: {utm_source: "google", utm_medium: "cpc", ...}
```

Для проверки cookies в браузере:
1. Откройте DevTools (F12)
2. Перейдите в Application → Cookies
3. Найдите cookies с префиксом `utm_`

## Важные моменты

1. **Перезапись меток**: Если пользователь переходит по новой ссылке с UTM-метками, старые метки перезаписываются новыми.

2. **Срок хранения**: Метки хранятся 90 дней с момента последнего сохранения.

3. **Приоритет**: Последние UTM-метки имеют приоритет над предыдущими.

4. **Опциональность**: Если UTM-меток нет в cookies, заказ создается без них (поля не обязательные).

5. **Безопасность**: Метки не содержат персональных данных и используются только для аналитики.

