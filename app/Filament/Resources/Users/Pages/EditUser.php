<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Pages\Concerns\ManagesBonusBalance;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;

class EditUser extends EditRecord
{
    use ManagesBonusBalance;

    protected static string $resource = UserResource::class;
    protected static ?string $title = 'Редактирование пользователя';

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->bonusBalanceSection(showOrderCount: true),
            $this->getFormContentComponent(),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
