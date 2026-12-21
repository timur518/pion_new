<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\Widgets\BonusOverview;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;
    protected static ?string $title = 'Пользователи и бонусы';

    protected function getHeaderWidgets(): array
    {
        return [BonusOverview::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
            ->label('Создать пользователя')
            ->icon('heroicon-o-plus'),
        ];
    }
}
