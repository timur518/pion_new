<?php

namespace Tests\Unit;

use App\Enums\VatCode;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Services\EvotorService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class EvotorServiceTest extends TestCase
{
    public function test_it_serializes_discounted_receipt_amounts_with_two_decimal_places(): void
    {
        $receipt = $this->receiptFor(
            total: '7800.00',
            items: [
                ['name' => 'Белый минимализм', 'price' => '4750.00', 'quantity' => 1],
                ['name' => 'Крем с ванилью', 'price' => '3350.00', 'quantity' => 1],
            ],
        );

        $this->assertSame(4574.07, $receipt['receipt']['items'][0]['price']);
        $this->assertSame(4574.07, $receipt['receipt']['items'][0]['sum']);
        $this->assertSame(3225.93, $receipt['receipt']['items'][1]['price']);
        $this->assertSame(3225.93, $receipt['receipt']['items'][1]['sum']);
        $this->assertSame(7800.0, $receipt['receipt']['total']);
        $this->assertSame(7800.0, $receipt['receipt']['payments'][0]['sum']);

        $json = $this->encodeReceipt($receipt);

        $this->assertStringContainsString('"price":4574.07', $json);
        $this->assertStringContainsString('"sum":3225.93', $json);
        $this->assertStringNotContainsString('4574.069999', $json);
        $this->assertStringNotContainsString('3225.929999', $json);
        $this->assertTrue(array_is_list(json_decode($json, true, flags: JSON_THROW_ON_ERROR)['receipt']['items']));
    }

    public function test_it_splits_multi_unit_lines_when_a_discount_creates_a_fractional_kopeck_share(): void
    {
        $receipt = $this->receiptFor(
            total: '29.50',
            items: [
                ['name' => 'Роза', 'price' => '10.00', 'quantity' => 3],
                ['name' => 'Лента', 'price' => '1.00', 'quantity' => 1],
            ],
        );

        $items = $receipt['receipt']['items'];

        $this->assertCount(4, $items);
        $this->assertSame([1, 1, 1, 1], array_column($items, 'quantity'));
        $this->assertSame(2950, array_sum(array_map(
            static fn (float $sum): int => (int) round($sum * 100),
            array_column($items, 'sum')
        )));
        $this->assertSame(29.5, $receipt['receipt']['total']);

        foreach ($items as $item) {
            $this->assertSame($item['price'] * $item['quantity'], $item['sum']);
        }
    }

    public function test_it_keeps_original_multi_unit_lines_when_there_is_no_discount(): void
    {
        $receipt = $this->receiptFor(
            total: '30.00',
            items: [
                ['name' => 'Роза', 'price' => '10.00', 'quantity' => 3],
            ],
        );

        $item = $receipt['receipt']['items'][0];

        $this->assertSame(3, $item['quantity']);
        $this->assertSame(10.0, $item['price']);
        $this->assertSame(30.0, $item['sum']);
        $this->assertSame(30.0, $receipt['receipt']['total']);
    }

    /**
     * @param array<int, array{name:string,price:string,quantity:int}> $items
     */
    private function receiptFor(string $total, array $items): array
    {
        $store = new Store([
            'vat_code' => VatCode::VAT_5,
            'email' => 'shop@example.test',
            'inn' => '1234567890',
            'sno' => 'usn_income',
        ]);

        $orderItems = array_map(static function (array $item): OrderItem {
            $orderItem = new OrderItem([
                'product_name' => $item['name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'total' => (string) ((float) $item['price'] * $item['quantity']),
            ]);
            $orderItem->setRelation('product', new Product(['name' => $item['name']]));

            return $orderItem;
        }, $items);

        $order = new Order([
            'order_number' => '85309',
            'total' => $total,
            'delivery_cost' => '0.00',
            'customer_email' => 'customer@example.test',
            'customer_phone' => '+79990000000',
            'customer_name' => 'Клиент',
        ]);
        $order->setRelation('store', $store);
        $order->setRelation('items', new Collection($orderItems));

        return app(EvotorService::class)->buildReceiptData($order);
    }

    private function encodeReceipt(array $receipt): string
    {
        $method = new \ReflectionMethod(EvotorService::class, 'encodeReceiptPayload');

        return $method->invoke(app(EvotorService::class), $receipt);
    }
}
