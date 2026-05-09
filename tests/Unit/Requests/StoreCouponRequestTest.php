<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Admin\StoreCouponRequest;
use App\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreCouponRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that discount code is required.
     */
    public function test_discount_code_is_required(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['discount_percent' => 10],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('code', $validator->errors()->toArray());
    }

    /**
     * Test that discount code must be at least 4 characters.
     */
    public function test_discount_code_minimum_length(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'ABC', 'discount_percent' => 10],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('code', $validator->errors()->toArray());
    }

    /**
     * Test that discount code must not exceed 20 characters.
     */
    public function test_discount_code_maximum_length(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => str_repeat('A', 21), 'discount_percent' => 10],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('code', $validator->errors()->toArray());
    }

    /**
     * Test that discount code must be alphanumeric.
     */
    public function test_discount_code_must_be_alphanumeric(): void
    {
        $request = new StoreCouponRequest();

        // Test with special characters
        $validator = Validator::make(
            ['code' => 'CODE-123', 'discount_percent' => 10],
            $request->rules()
        );
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('code', $validator->errors()->toArray());

        // Test with spaces
        $validator = Validator::make(
            ['code' => 'CODE 123', 'discount_percent' => 10],
            $request->rules()
        );
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('code', $validator->errors()->toArray());
    }

    /**
     * Test that discount code must be unique.
     */
    public function test_discount_code_must_be_unique(): void
    {
        Coupon::create([
            'code' => 'EXISTING',
            'discount_percent' => 10,
            'is_active' => true
        ]);

        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'EXISTING', 'discount_percent' => 10],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('code', $validator->errors()->toArray());
    }

    /**
     * Test that discount percentage is required.
     */
    public function test_discount_percentage_is_required(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'CODE123'],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('discount_percent', $validator->errors()->toArray());
    }

    /**
     * Test that discount percentage must be at least 1.
     */
    public function test_discount_percentage_minimum_value(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'CODE123', 'discount_percent' => 0],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('discount_percent', $validator->errors()->toArray());
    }

    /**
     * Test that discount percentage must not exceed 100.
     */
    public function test_discount_percentage_maximum_value(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'CODE123', 'discount_percent' => 101],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('discount_percent', $validator->errors()->toArray());
    }

    /**
     * Test that valid discount code passes validation.
     */
    public function test_valid_discount_code_passes_validation(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'SAVE20', 'discount_percent' => 20],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that alphanumeric code with numbers passes validation.
     */
    public function test_alphanumeric_code_with_numbers_passes(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'CODE123', 'discount_percent' => 15],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that discount code with exactly 4 characters passes validation.
     */
    public function test_discount_code_with_minimum_valid_length(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'ABCD', 'discount_percent' => 10],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that discount code with exactly 20 characters passes validation.
     */
    public function test_discount_code_with_maximum_valid_length(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => str_repeat('A', 20), 'discount_percent' => 10],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that discount percentage of 1 passes validation.
     */
    public function test_discount_percentage_minimum_valid_value(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'CODE123', 'discount_percent' => 1],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that discount percentage of 100 passes validation.
     */
    public function test_discount_percentage_maximum_valid_value(): void
    {
        $request = new StoreCouponRequest();
        $validator = Validator::make(
            ['code' => 'CODE123', 'discount_percent' => 100],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }
}
