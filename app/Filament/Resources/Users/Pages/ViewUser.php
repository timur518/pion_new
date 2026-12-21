<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Livewire\Attributes\On;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('Имя'),
            TextEntry::make('email')->label('Email'),
            TextEntry::make('phone')->label('Телефон')->placeholder('—'),
            TextEntry::make('city.name')->label('Город')->placeholder('—'),
            TextEntry::make('bonus_balance')->label('Бонусный баланс')->numeric(),
            TextEntry::make('orders_count')->label('Количество заказов')->counts('orders')->numeric(),
        ]);
    }

    #[On('bonus-balance-updated')]
    public function refreshBonusBalance(): void
    {
        $this->getRecord()->refresh();
    }
}
