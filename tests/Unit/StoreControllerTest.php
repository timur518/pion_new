<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\V1\StoreController;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class StoreControllerTest extends TestCase
{
    public function test_it_filters_delivery_periods_using_real_time_comparison(): void
    {
        $controller = new class extends StoreController {
            public function filter(Collection $deliveryPeriods, Carbon $threshold): Collection
            {
                return $this->filterDeliveryPeriodsByThreshold($deliveryPeriods, $threshold);
            }
        };

        $threshold = Carbon::create(2026, 8, 11, 10, 30, 0);

        $deliveryPeriods = collect([
            (object) ['time_range' => '09:00 - 12:00'],
            (object) ['time_range' => '10:30 - 12:00'],
            (object) ['time_range' => '14:00 - 18:00'],
            (object) ['time_range' => 'bad value'],
        ]);

        $filtered = $controller->filter($deliveryPeriods, $threshold);

        $this->assertCount(2, $filtered);
        $this->assertSame(['10:30 - 12:00', '14:00 - 18:00'], array_values($filtered->pluck('time_range')->all()));
    }
}
