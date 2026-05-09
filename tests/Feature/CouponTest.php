<?php

namespace Tests\Feature;

use App\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupon_can_be_created_with_required_attributes()
    {
        $coupon = Coupon::create([
            'code' => 'SAVE20',
            'discount_percent' => 20,
            'expires_at' => now()->addDays(7),
            'is_active' => true,
        ]);

        $this->assertEquals('SAVE20', $coupon->code);
        $this->assertEquals(20, $coupon->discount_percent);
        $this->assertTrue($coupon->is_active);
    }

    public function test_coupon_is_valid_when_active_and_not_expired()
    {
        $coupon = Coupon::create([
            'code' => 'VALID',
            'discount_percent' => 15,
            'expires_at' => now()->addDays(5),
            'is_active' => true,
        ]);

        $this->assertTrue($coupon->isValid());
    }

    public function test_coupon_is_valid_when_active_and_expires_at_is_null()
    {
        $coupon = Coupon::create([
            'code' => 'NOEXPIRY',
            'discount_percent' => 10,
            'expires_at' => null,
            'is_active' => true,
        ]);

        $this->assertTrue($coupon->isValid());
    }

    public function test_coupon_is_invalid_when_not_active()
    {
        $coupon = Coupon::create([
            'code' => 'INACTIVE',
            'discount_percent' => 25,
            'expires_at' => now()->addDays(10),
            'is_active' => false,
        ]);

        $this->assertFalse($coupon->isValid());
    }

    public function test_coupon_is_invalid_when_expired()
    {
        $coupon = Coupon::create([
            'code' => 'EXPIRED',
            'discount_percent' => 30,
            'expires_at' => now()->subDays(1),
            'is_active' => true,
        ]);

        $this->assertFalse($coupon->isValid());
    }

    public function test_coupon_calculates_discount_correctly()
    {
        $coupon = Coupon::create([
            'code' => 'DISCOUNT50',
            'discount_percent' => 50,
            'expires_at' => now()->addDays(7),
            'is_active' => true,
        ]);

        $subtotal = 200.00;
        $discount = $coupon->calculateDiscount($subtotal);

        $this->assertEquals(100.00, $discount);
    }

    public function test_coupon_calculates_discount_for_zero_subtotal()
    {
        $coupon = Coupon::create([
            'code' => 'ZERO',
            'discount_percent' => 20,
            'expires_at' => now()->addDays(7),
            'is_active' => true,
        ]);

        $discount = $coupon->calculateDiscount(0.00);

        $this->assertEquals(0.00, $discount);
    }

    public function test_coupon_calculates_discount_with_decimal_percentage()
    {
        $coupon = Coupon::create([
            'code' => 'DECIMAL',
            'discount_percent' => 15,
            'expires_at' => now()->addDays(7),
            'is_active' => true,
        ]);

        $subtotal = 100.00;
        $discount = $coupon->calculateDiscount($subtotal);

        $this->assertEquals(15.00, $discount);
    }

    public function test_coupon_expires_at_is_cast_to_datetime()
    {
        $expiryDate = now()->addDays(10);

        $coupon = Coupon::create([
            'code' => 'DATECAST',
            'discount_percent' => 10,
            'expires_at' => $expiryDate,
            'is_active' => true,
        ]);

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $coupon->expires_at);
    }

    public function test_coupon_is_active_is_cast_to_boolean()
    {
        $coupon = Coupon::create([
            'code' => 'BOOLCAST',
            'discount_percent' => 10,
            'expires_at' => now()->addDays(7),
            'is_active' => 1,
        ]);

        $this->assertTrue($coupon->is_active);
        $this->assertIsBool($coupon->is_active);
    }

    public function test_coupon_discount_percent_is_cast_to_integer()
    {
        $coupon = Coupon::create([
            'code' => 'INTCAST',
            'discount_percent' => '25',
            'expires_at' => now()->addDays(7),
            'is_active' => true,
        ]);

        $this->assertEquals(25, $coupon->discount_percent);
        $this->assertIsInt($coupon->discount_percent);
    }
}
