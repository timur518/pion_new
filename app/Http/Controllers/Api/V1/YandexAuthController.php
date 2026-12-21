<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\TelegramService;
use App\Support\Logger\SiteLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class YandexAuthController extends Controller
{
    /**
     * Возвращает URL для редиректа на Яндекс OAuth
     */
    public function redirect(): JsonResponse
    {
        $params = http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.yandex.client_id'),
            'redirect_uri' => config('services.yandex.redirect'),
        ]);

        return response()->json([
            'url' => 'https://oauth.yandex.ru/authorize?' . $params,
        ]);
    }

    /**
     * Принимает code от фронтенда, обменивает на токен, создаёт/находит пользователя
     */
    public function callback(Request $request, TelegramService $telegramService): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
        ]);

        // Пытаемся обменять code на access_token с retry-логикой
        $tokenResponse = $this->getAccessToken($request->code);

        if (!$tokenResponse) {
            return response()->json([
                'message' => 'Код авторизации истёк или неверен. Пожалуйста, попробуйте снова.',
            ], 422);
        }

        $accessToken = $tokenResponse['access_token'] ?? null;
        if (!$accessToken) {
            return response()->json([
                'message' => 'Не удалось получить токен от Яндекса',
            ], 422);
        }

        // 2. Получаем данные пользователя от Яндекса
        $userInfoResponse = Http::withHeaders([
            'Authorization' => 'OAuth ' . $accessToken,
        ])->get('https://login.yandex.ru/info', [
            'format' => 'json',
        ]);

        if ($userInfoResponse->failed()) {
            SiteLogger::error('Yandex OAuth: ошибка получения профиля', [
                'status' => $userInfoResponse->status(),
                'body' => $userInfoResponse->body(),
            ]);

            return response()->json([
                'message' => 'Не удалось получить данные пользователя от Яндекса',
            ], 422);
        }

        $yandexUser = $userInfoResponse->json();
        $yandexId = $yandexUser['id'];
        $rawEmail = $yandexUser['default_email'] ?? null;
        $name = $yandexUser['display_name'] ?? $yandexUser['real_name'] ?? 'Пользователь';
        $phone = $this->normalizePhone($yandexUser['default_phone']['number'] ?? null);
        $email = $this->resolveEmail($rawEmail, $phone, $yandexId);

        // 3. Ищем пользователя по yandex_id
        $user = User::where('yandex_id', $yandexId)->first();

        // 4. Если не нашли по yandex_id, пробуем по email
        if (!$user && $email) {
            $user = User::where('email', $email)->first();

            if ($user) {
                // Привязываем yandex_id к существующему пользователю
                $user->update(['yandex_id' => $yandexId]);
            }
        }

        // 5. Если не нашли по yandex_id и email, пробуем по телефону
        if (!$user && $phone) {
            $user = User::where('phone', $phone)->first();

            if ($user) {
                // Привязываем yandex_id к существующему пользователю
                $user->update(['yandex_id' => $yandexId]);
            }
        }

        $isNewUser = false;

        // 6. Если пользователь не найден — создаём нового
        if (!$user) {
            $user = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $name, $email, $phone, $yandexId): User {
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'yandex_id' => $yandexId,
                    'password' => null,
                    'city_id' => $request->city_id,
                ]);

                $user->assignRole('customer');
                app(\App\Services\BonusService::class)->grantWelcome($user);

                return $user->refresh();
            });
            $isNewUser = true;

            // Уведомляем в Telegram о новой регистрации
            try {
                $telegramService->sendNewUserRegistrationNotification($user);
            } catch (\Exception $e) {
                SiteLogger::error('Yandex OAuth: ошибка отправки Telegram уведомления', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // city_admin может авторизоваться только в админке
        if ($user->hasRole('city_admin')) {
            return response()->json([
                'message' => 'Админ может авторизоваться только в админке!',
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => $isNewUser ? 'Регистрация через Яндекс прошла успешно' : 'Вход через Яндекс выполнен успешно',
            'user' => new UserResource($user),
            'token' => $token,
        ], $isNewUser ? 201 : 200);
    }

    /**
     * Обмен code на access_token с обработкой ошибок
     */
    private function getAccessToken(string $code): ?array
    {
        try {
            $tokenResponse = Http::asForm()->timeout(10)->post('https://oauth.yandex.ru/token', [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'client_id' => config('services.yandex.client_id'),
                'client_secret' => config('services.yandex.client_secret'),
                'redirect_uri' => config('services.yandex.redirect'),
            ]);

            if ($tokenResponse->successful()) {
                return $tokenResponse->json();
            }

            $responseData = $tokenResponse->json();
            $errorDescription = $responseData['error_description'] ?? 'Unknown error';
            $errorCode = $responseData['error'] ?? 'unknown';

            if ($this->isExpectedInvalidGrant($errorCode, $errorDescription)) {
                return null;
            }

            SiteLogger::warning('Yandex OAuth: ошибка получения токена', [
                'status' => $tokenResponse->status(),
                'error_code' => $errorCode,
                'error_description' => $errorDescription,
                'body' => $tokenResponse->body(),
            ]);

            return null;
        } catch (\Exception $e) {
            SiteLogger::error('Yandex OAuth: исключение при получении токена', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return null;
        }
    }

    private function isExpectedInvalidGrant(string $errorCode, string $errorDescription): bool
    {
        if ($errorCode !== 'invalid_grant') {
            return false;
        }

        $description = mb_strtolower($errorDescription);

        return str_contains($description, 'code has expired')
            || str_contains($description, 'code expired')
            || str_contains($description, 'already used');
    }

    private function resolveEmail(?string $email, ?string $phone, string|int $yandexId): string
    {
        $email = is_string($email) ? strtolower(trim($email)) : '';

        if ($email !== '') {
            return $email;
        }

        if ($phone) {
            $digits = preg_replace('/\D/', '', $phone);
            if (!empty($digits)) {
                return $digits . '@yandex.ru';
            }
        }

        return 'yandex_' . $yandexId . '@yandex.ru';
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);

        if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
            $digits = '7' . substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            $digits = '7' . $digits;
        }

        if (strlen($digits) !== 11) {
            return trim($phone);
        }

        return sprintf(
            '+7(%s)%s-%s-%s',
            substr($digits, 1, 3),
            substr($digits, 4, 3),
            substr($digits, 7, 2),
            substr($digits, 9, 2)
        );
    }
}
