<?php

namespace Tests\Unit;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_a_candidate_when_it_is_free(): void
    {
        $this->assertSame('12345', Order::generateOrderNumber(
            candidateGenerator: fn () => 12345
        ));
    }

    public function test_it_retries_when_a_candidate_already_exists(): void
    {
        Order::create([
            'order_number' => '12345',
            'status' => 'new',
            'payment_type' => 'on_delivery',
            'payment_status' => 'pending',
        ]);

        $attempts = [12345, 23456];

        $this->assertSame('23456', Order::generateOrderNumber(
            candidateGenerator: function () use (&$attempts): int {
                return array_shift($attempts);
            }
        ));
    }

    public function test_it_does_not_reject_existing_high_random_numbers_if_the_candidate_is_free(): void
    {
        Order::create([
            'order_number' => '98500',
            'status' => 'new',
            'payment_type' => 'on_delivery',
            'payment_status' => 'pending',
        ]);

        $this->assertSame('10000', Order::generateOrderNumber(
            candidateGenerator: fn () => 10000
        ));
    }
}
