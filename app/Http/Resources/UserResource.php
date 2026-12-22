<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'bonuses' => $this->when(app(\App\Services\BonusService::class)->settings()['enabled'], fn () => [
                'balance' => (int) $this->bonus_balance,
                'available_points' => app(\App\Services\BonusService::class)->availableBalance($this->resource),
            ]),
            'city_id' => $this->city_id,
            'city' => $this->when($this->city, [
                'id' => $this->city?->id,
                'name' => $this->city?->name,
            ]),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
