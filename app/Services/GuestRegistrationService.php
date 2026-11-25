<?php

namespace App\Services;

use App\Mail\GuestRegistrationMail;
use App\Models\User;
use App\Support\Logger\SiteLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GuestRegistrationService
{
    public function __construct(
        private EmailService $emailService
    ) {}
    /**
     * Зарегистрировать нового пользователя или найти существующего по email/телефону
     *
     * @param string $name Имя пользователя
     * @param string $phone Телефон
     * @param string $email Email
     * @param int|null $cityId ID города
     * @return array{user: User, token: string, is_new: bool}
     */
    public function registerOrFind(string $name, string $phone, string $email, ?int $cityId = null): array
    {
        // Ищем существующего пользователя по email или телефону
        $existingUser = User::where('email', $email)
            ->orWhere('phone', $phone)
            ->first();

        if ($existingUser) {
            // Пользователь уже существует — создаём токен и возвращаем
            // TODO: Это не безопасно! Можно войти в аккаунт без авторизации - через создание заказа.
            $token = $existingUser->createToken('guest_order_token')->plainTextToken;

            return [
                'user' => $existingUser,
                'token' => $token,
                'is_new' => false,
            ];
        }

        // Создаём нового пользователя
        $password = $this->generatePassword();

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => Hash::make($password),
            'city_id' => $cityId,
        ]);

        // Назначаем роль customer
        $user->assignRole('customer');

        // Создаём токен авторизации
        $token = $user->createToken('guest_order_token')->plainTextToken;

        DB::afterCommit(function () use ($user, $password, $email, $phone) {
            $this->sendRegistrationEmail($user, $password);
            $this->sendTelegramNotification($user);

            SiteLogger::info('Зарегистрирован пользователь при оформлении заказа', [
                'user_id' => $user->id,
                'email' => $email,
                'phone' => $phone,
            ]);
        });

        return [
            'user' => $user,
            'token' => $token,
            'is_new' => true,
        ];
    }

    /**
     * Генерация случайного пароля
     */
    private function generatePassword(): string
    {
        // Генерируем пароль из 8 символов: буквы и цифры
        return Str::random(8);
    }

    /**
     * Отправка email с данными для входа
     */
    private function sendRegistrationEmail(User $user, string $password): void
    {
        try {
            $this->emailService->send($user->email, new GuestRegistrationMail($user, $password));

            //Логирование письма о регистрации
//            Log::info('Отправлено письмо о регистрации', [
//                'user_id' => $user->id,
//                'email' => $user->email,
//            ]);
        } catch (\Exception $e) {
            SiteLogger::error('Ошибка отправки email о регистрации', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Отправка Telegram уведомления о новой регистрации
     */
    private function sendTelegramNotification(User $user): void
    {
        try {
            $telegramService = app(TelegramService::class);
            $telegramService->sendNewUserRegistrationNotification($user);
        } catch (\Exception $e) {
            SiteLogger::error('Ошибка отправки телеграм уведомления о регистрации', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
