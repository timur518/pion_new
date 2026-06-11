# Авторизация через Яндекс ID — План реализации

## Общий flow (Authorization Code)

1. Пользователь нажимает кнопку «Войти через Яндекс ID» в модалке
2. Происходит редирект на страницу Яндекс OAuth
3. Яндекс после авторизации перенаправляет на callback-URL с `code`
4. Фронтенд ловит `code` и отправляет его на бэкенд
5. Бэкенд обменивает `code` на access_token Яндекса, получает данные пользователя
6. Бэкенд ищет/создаёт пользователя, выдаёт Sanctum-токен
7. Фронтенд сохраняет токен и логинит пользователя

---

## Бэкенд (Laravel)

### 1. Конфигурация — `config/services.php`
- Добавить секцию `yandex` с `client_id`, `client_secret`, `redirect` из `.env`

### 2. Миграция — таблица `users`
- `yandex_id` (nullable, string) — ID пользователя в Яндексе
- Индекс по `yandex_id`

### 3. Модель `User`
- Добавить `yandex_id` в `$fillable`
- Сделать `password` nullable (для пользователей, зарегистрированных через Яндекс)

### 4. Контроллер `YandexAuthController`
Два эндпоинта:

- `GET /api/v1/auth/yandex/redirect` — возвращает URL для редиректа на Яндекс OAuth (с `client_id`, `redirect_uri`, `response_type=code`)
- `POST /api/v1/auth/yandex/callback` — принимает `code` от фронтенда, обменивает на токен через `https://oauth.yandex.ru/token`, получает профиль через `https://login.yandex.ru/info`, создаёт/находит пользователя по `yandex_id` (или привязывает по email), возвращает Sanctum-токен + user

### 5. Роуты — `routes/api.php`
- Добавить `auth/yandex/redirect` и `auth/yandex/callback` (публичные, без `auth:sanctum`)

---

## Фронтенд (React)

### 6. API Config — `apiConfig.ts`
- Добавить эндпоинты `YANDEX_REDIRECT` и `YANDEX_CALLBACK` в секцию `AUTH`

### 7. authService — `authService.ts`
- `getYandexAuthUrl()` — запрос на бэкенд для получения URL авторизации
- `loginWithYandex(code: string)` — отправка `code` на бэкенд, сохранение токена

### 8. AuthContext — `AuthContext.tsx`
- Добавить метод `loginWithYandex(code: string)` в контекст

### 9. Компонент callback-страницы
- При переходе по callback-URL ловит `code` из query-параметров
- Вызывает `loginWithYandex(code)`
- При успехе перенаправляет на главную

### 10. Кнопка «Войти через Яндекс ID» — `LoginForm.tsx` и `RegisterForm.tsx`
- Кнопка с логотипом Яндекса
- По клику вызывает `getYandexAuthUrl()` и делает `window.location.href = url`

---

## Переменные окружения (.env)

```
YANDEX_CLIENT_ID=
YANDEX_CLIENT_SECRET=
YANDEX_REDIRECT_URI=https://yourdomain.com/auth/yandex/callback
```

## Предварительные шаги

- Зарегистрировать приложение в [Яндекс OAuth](https://oauth.yandex.ru/) и получить `CLIENT_ID` и `CLIENT_SECRET`
- Указать Redirect URI в настройках приложения Яндекса
