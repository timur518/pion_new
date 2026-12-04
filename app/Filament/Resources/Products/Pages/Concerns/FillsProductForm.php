<?php

namespace App\Filament\Resources\Products\Pages\Concerns;

trait FillsProductForm
{
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load images
        $data['images'] = $this->record->images->pluck('image')->toArray();

        // Load composition (ingredients)
        $data['composition'] = $this->record->ingredients->map(function ($ingredient) {
            return [
                'ingredient_id' => $ingredient->id,
                'quantity' => $ingredient->pivot->quantity,
            ];
        })->toArray();

        return $data;
    }
}
