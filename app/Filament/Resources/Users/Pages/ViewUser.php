<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Pages\Concerns\ManagesBonusBalance;
use App\Filament\Resources\Users\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewUser extends ViewRecord
{
    use ManagesBonusBalance;

    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Карточка пользователя';

    protected function getHeaderActions(): array
    {
        return [EditAction::make()->label('Редактировать пользователя')];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        View::make('filament.users.profile')
                            ->viewData(fn (): array => [
                                'user' => $this->getRecord()->loadMissing('city')->loadCount('orders')->loadMax('orders', 'created_at'),
                            ]),
                    ]),
                Grid::make(['default' => 1, 'md' => 2])
                    ->schema([
                        Section::make('Контакты')
                            ->icon('heroicon-o-identification')
                            ->schema([
                                View::make('filament.users.contacts')->viewData(fn (): array => ['user' => $this->getRecord()]),
                            ]),
                        $this->bonusBalanceSection(),
                    ]),
                Livewire::make(OrdersRelationManager::class, fn (): array => [
                    'ownerRecord' => $this->getRecord(),
                    'pageClass' => static::class,
                ])
                    ->key('user-order-history')
                    ->visible(fn (): bool => OrdersRelationManager::canViewForRecord($this->getRecord(), static::class)),
            ]);
    }
}
