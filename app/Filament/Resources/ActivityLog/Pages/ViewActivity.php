<?php

namespace App\Filament\Resources\ActivityLog\Pages;

use MrAdder\FilamentLogger\Resources\ActivityResource\Pages\ViewActivity as BaseViewActivity;

class ViewActivity extends BaseViewActivity
{
    public function mountCanAuthorizeResourceAccess(): void
    {
        $this->authorizeAccess();
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }
}
