<?php

namespace App\Filament\Resources\Stores\Pages;

use App\Filament\Resources\Stores\StoreResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class EditStore extends EditRecord
{
    private const YOOKASSA_SECRET_KEY_PIN = '0987';

    protected static string $resource = StoreResource::class;

    #[Locked]
    public ?string $unlockedYooKassaKey = null;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    public function isYooKassaSecretKeyUnlocked(): bool
    {
        return $this->matchesUnlockedKey($this->getRecord()->yookassa_secret_key);
    }

    public function unlockYooKassaSecretKey(): void
    {
        $this->authorizeAccess();

        $record = $this->getRecord();
        if (blank($record->yookassa_secret_key)) {
            return;
        }

        $rateKey = 'yookassa-key-pin:' . auth()->id() . ':' . $record->getKey();
        $pin = $this->data['yookassa_secret_key_pin'] ?? null;
        $this->data['yookassa_secret_key_pin'] = null;

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'data.yookassa_secret_key_pin' => 'Слишком много попыток. Попробуйте через минуту.',
            ]);
        }

        if (! is_string($pin) || ! hash_equals(self::YOOKASSA_SECRET_KEY_PIN, $pin)) {
            RateLimiter::hit($rateKey, 60);

            throw ValidationException::withMessages([
                'data.yookassa_secret_key_pin' => 'Неверный PIN-код.',
            ]);
        }

        RateLimiter::clear($rateKey);
        $this->resetErrorBag('data.yookassa_secret_key_pin');
        $this->unlockedYooKassaKey = $this->fingerprint($record->yookassa_secret_key);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (blank($data['yookassa_secret_key'] ?? null)) {
            unset($data['yookassa_secret_key']);

            return parent::handleRecordUpdate($record, $data);
        }

        return $record->getConnection()->transaction(function () use ($record, $data): Model {
            $current = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());

            if (filled($current->yookassa_secret_key) && ! $this->matchesUnlockedKey($current->yookassa_secret_key)) {
                throw ValidationException::withMessages([
                    'data.yookassa_secret_key' => 'Разблокируйте редактирование ключа с помощью PIN-кода.',
                ]);
            }

            return parent::handleRecordUpdate($record, $data);
        });
    }

    protected function afterSave(): void
    {
        $this->unlockedYooKassaKey = null;
        $this->data['yookassa_secret_key'] = $this->getRecord()->yookassa_secret_key;
        $this->data['yookassa_secret_key_pin'] = null;
    }

    private function matchesUnlockedKey(?string $secretKey): bool
    {
        return $secretKey !== null
            && $this->unlockedYooKassaKey !== null
            && hash_equals($this->unlockedYooKassaKey, $this->fingerprint($secretKey));
    }

    private function fingerprint(string $secretKey): string
    {
        return hash_hmac('sha256', $secretKey, config('app.key'));
    }
}
