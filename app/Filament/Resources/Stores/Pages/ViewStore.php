<?php

namespace App\Filament\Resources\Stores\Pages;

use App\Filament\Resources\Stores\StoreResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Arr;

class ViewStore extends ViewRecord
{
    protected static string $resource = StoreResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (StoreResource::canEdit($this->getRecord())) {
            return $data;
        }

        return Arr::except($data, ['yookassa_secret_key', 'yandex_pay_api_key', 'evotor_password', 'evotor_token']);
    }
}
