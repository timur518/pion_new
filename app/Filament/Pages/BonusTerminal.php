<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

use \BezhanSalleh\FilamentShield\Traits\HasPageShield;

class BonusTerminal extends Page
{
    protected string $view = 'filament.pages.bonus-terminal';

    protected static ?string $navigationLabel = 'Баллы клиента';

    protected static ?string $title = 'Баллы клиента';

    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-gift';

    protected static string|null|\UnitEnum $navigationGroup = 'Бонусная система';
}
