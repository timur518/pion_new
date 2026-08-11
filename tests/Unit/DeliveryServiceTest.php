<?php

namespace Tests\Unit;

use App\Models\Store;
use App\Services\DeliveryService;
use Tests\TestCase;

class DeliveryServiceTest extends TestCase
{
    public function test_it_detects_blocked_free_delivery_dates_from_repeater_state(): void
    {
        $store = new Store([
            'free_delivery_blocked_dates' => [
                ['date' => '2026-08-15'],
                ['date' => '16.08.2026'],
            ],
        ]);

        $service = app(DeliveryService::class);

        $this->assertTrue($service->isFreeDeliveryBlockedForDate($store, '2026-08-15'));
        $this->assertTrue($service->isFreeDeliveryBlockedForDate($store, '16.08.2026'));
        $this->assertFalse($service->isFreeDeliveryBlockedForDate($store, '2026-08-17'));
        $this->assertFalse($service->isFreeDeliveryBlockedForDate($store, null));
    }
}
