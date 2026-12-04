<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\Pages\Concerns\FillsProductForm;
use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\ViewRecord;

class ViewProduct extends ViewRecord
{
    use FillsProductForm;

    protected static string $resource = ProductResource::class;

    public function getTitle(): string
    {
        return 'Просмотр товара: ' . $this->record->name;
    }
}
