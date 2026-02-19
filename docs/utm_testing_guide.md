# Инструкция по тестированию UTM-меток

## Подготовка

1. Убедитесь, что фронтенд собран:
   ```bash
   npm run build
   ```

2. Запустите сервер разработки:
   ```bash
   php artisan serve
   ```

## Тест 1: Сохранение UTM-меток в cookies

### Шаги:
1. Откройте браузер в режиме инкогнито (чтобы не было старых cookies)
2. Перейдите по ссылке с UTM-метками:
   ```
   http://localhost:8000/?utm_source=google&utm_medium=cpc&utm_campaign=test_campaign&utm_content=banner_1&utm_term=flowers&from=landing_page
   ```
3. Откройте DevTools (F12) → Console
4. Вы должны увидеть сообщение:
   ```
   [UTM Tracker] UTM-метки сохранены: {utm_source: "google", utm_medium: "cpc", ...}
   ```

### Проверка cookies:
1. DevTools (F12) → Application → Cookies → http://localhost:8000
2. Найдите cookies с префиксом `utm_`:
   - `utm_utm_source` = `google`
   - `utm_utm_medium` = `cpc`
   - `utm_utm_campaign` = `test_campaign`
   - `utm_utm_content` = `banner_1`
   - `utm_utm_term` = `flowers`
   - `utm_from` = `landing_page`

### Ожидаемый результат:
✅ Все UTM-метки сохранены в cookies со сроком жизни 90 дней

---

## Тест 2: Передача UTM-меток в заказ

### Шаги:
1. Не закрывая браузер после Теста 1 (чтобы cookies остались)
2. Добавьте товар в корзину
3. Нажмите "Оформить заказ"
4. Заполните форму заказа
5. Откройте DevTools (F12) → Network
6. Отправьте заказ
7. Найдите запрос `POST /api/v1/orders`
8. Посмотрите на тело запроса (Request Payload)

### Ожидаемый результат:
✅ В теле запроса должны быть UTM-поля:
```json
{
  "utm_source": "google",
  "utm_medium": "cpc",
  "utm_campaign": "test_campaign",
  "utm_content": "banner_1",
  "utm_term": "flowers",
  "from": "landing_page",
  ...
}
```

---

## Тест 3: Отображение UTM-меток в админ-панели

### Шаги:
1. Войдите в админ-панель Filament
2. Перейдите в раздел "Заказы"
3. Откройте созданный заказ
4. Найдите секцию "UTM-метки и источник"

### Ожидаемый результат:
✅ Все UTM-метки отображаются в админ-панели:
- UTM Source: `google`
- UTM Medium: `cpc`
- UTM Campaign: `test_campaign`
- UTM Content: `banner_1`
- UTM Term: `flowers`
- Источник: `landing_page`

---

## Тест 4: Получение UTM-меток через API

### Шаги:
1. Получите токен авторизации
2. Выполните запрос:
   ```bash
   curl -X GET http://localhost:8000/api/v1/orders/{order_id} \
     -H "Authorization: Bearer {your-token}"
   ```

### Ожидаемый результат:
✅ В ответе API должны быть UTM-поля:
```json
{
  "order": {
    "id": 1,
    "order_number": "12345",
    ...
    "utm_source": "google",
    "utm_medium": "cpc",
    "utm_campaign": "test_campaign",
    "utm_content": "banner_1",
    "utm_term": "flowers",
    "from": "landing_page",
    ...
  }
}
```

---

## Тест 5: Заказ без UTM-меток

### Шаги:
1. Откройте браузер в режиме инкогнито
2. Перейдите на сайт БЕЗ UTM-меток:
   ```
   http://localhost:8000/
   ```
3. Добавьте товар в корзину
4. Оформите заказ

### Ожидаемый результат:
✅ Заказ создается успешно
✅ UTM-поля в заказе пустые (null)
✅ Никаких ошибок не возникает

---

## Тест 6: Перезапись UTM-меток

### Шаги:
1. Перейдите по первой ссылке:
   ```
   http://localhost:8000/?utm_source=google&utm_campaign=campaign_1
   ```
2. Проверьте cookies (должны быть `google` и `campaign_1`)
3. Перейдите по второй ссылке:
   ```
   http://localhost:8000/?utm_source=yandex&utm_campaign=campaign_2
   ```
4. Проверьте cookies снова

### Ожидаемый результат:
✅ Cookies обновились:
- `utm_utm_source` = `yandex` (было `google`)
- `utm_utm_campaign` = `campaign_2` (было `campaign_1`)

---

## Тест 7: Срок жизни cookies (90 дней)

### Шаги:
1. Сохраните UTM-метки (Тест 1)
2. В DevTools → Application → Cookies
3. Проверьте поле "Expires / Max-Age" для cookies с префиксом `utm_`

### Ожидаемый результат:
✅ Срок жизни cookies = 90 дней от текущей даты

---

## Возможные проблемы и решения

### Проблема: UTM-метки не сохраняются в cookies
**Решение:**
- Проверьте консоль браузера на наличие ошибок
- Убедитесь, что `js-cookie` установлен: `npm list js-cookie`
- Проверьте, что хук `useUtmTracking()` вызывается в `App.tsx`

### Проблема: UTM-метки не передаются в API
**Решение:**
- Проверьте Network → Request Payload
- Убедитесь, что `getUtmFromCookies()` вызывается в `ModalsContext.tsx`
- Проверьте, что cookies не заблокированы браузером

### Проблема: UTM-метки не отображаются в админ-панели
**Решение:**
- Проверьте, что миграция выполнена: `php artisan migrate:status`
- Убедитесь, что поля добавлены в `ViewOrder.php`
- Очистите кеш: `php artisan cache:clear`

