<?php

namespace Tests\Unit;

use App\Helpers\PiiMasker;
use PHPUnit\Framework\TestCase;

class PiiMaskerTest extends TestCase
{
    public function test_it_masks_personal_values_at_any_depth_and_keeps_the_rest(): void
    {
        $masked = PiiMasker::mask([
            'id' => 1001,
            'total_price' => '2499.00',
            'contact_email' => 'jane.doe@example.com',
            'customer' => [
                'id' => 42,
                'email' => 'jane.doe@example.com',
                'phone' => '+923001234567',
                'first_name' => 'Jane',
                'note' => null,
            ],
            'shipping_address' => ['address1' => '12 Mall Road', 'city' => 'Lahore', 'country_code' => 'PK'],
        ]);

        $this->assertSame(1001, $masked['id']);
        $this->assertSame('2499.00', $masked['total_price']);
        $this->assertSame('j***@example.com', $masked['contact_email']);
        $this->assertSame(42, $masked['customer']['id']);
        $this->assertSame('j***@example.com', $masked['customer']['email']);
        $this->assertSame('********4567', $masked['customer']['phone']);
        $this->assertNotSame('Jane', $masked['customer']['first_name']);
        $this->assertNull($masked['customer']['note']);
        $this->assertNotSame('12 Mall Road', $masked['shipping_address']['address1']);
        $this->assertNotSame('Lahore', $masked['shipping_address']['city']);
        $this->assertSame('PK', $masked['shipping_address']['country_code']);
    }

    public function test_short_or_malformed_values_are_fully_masked(): void
    {
        $this->assertSame('••••', PiiMasker::email('not-an-email'));
        $this->assertSame('••••', PiiMasker::phone('123'));
    }
}
