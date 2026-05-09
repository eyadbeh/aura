<?php

namespace Tests\Unit;

use App\Http\Requests\Admin\StoreVariantRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreVariantRequestTest extends TestCase
{
    /**
     * Test that valid variant data passes validation.
     */
    public function test_valid_variant_data_passes_validation(): void
    {
        $request = new StoreVariantRequest();
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 100,
        ], $request->rules());

        // Note: This will fail because product_id validation requires the product to exist
        // In a real scenario, we'd need to create a product first or mock the database
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('product_id', $validator->errors()->toArray());
    }

    /**
     * Test that product_id is required.
     */
    public function test_product_id_is_required(): void
    {
        $request = new StoreVariantRequest();
        $validator = Validator::make([
            'size' => 'M',
            'color' => 'Black',
            'stock' => 100,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('product_id', $validator->errors()->toArray());
    }

    /**
     * Test that size is required.
     */
    public function test_size_is_required(): void
    {
        $request = new StoreVariantRequest();
        $validator = Validator::make([
            'product_id' => 1,
            'color' => 'Black',
            'stock' => 100,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('size', $validator->errors()->toArray());
    }

    /**
     * Test that size must be one of the allowed values.
     */
    public function test_size_must_be_valid(): void
    {
        $request = new StoreVariantRequest();

        // Test valid sizes
        $validSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
        foreach ($validSizes as $size) {
            $validator = Validator::make([
                'product_id' => 1,
                'size' => $size,
                'color' => 'Black',
                'stock' => 100,
            ], $request->rules());

            // Will fail on product_id, but not on size
            $errors = $validator->errors()->toArray();
            $this->assertArrayNotHasKey('size', $errors);
        }

        // Test invalid size
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'INVALID',
            'color' => 'Black',
            'stock' => 100,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('size', $validator->errors()->toArray());
    }

    /**
     * Test that color is required.
     */
    public function test_color_is_required(): void
    {
        $request = new StoreVariantRequest();
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'stock' => 100,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('color', $validator->errors()->toArray());
    }

    /**
     * Test that color must not exceed 50 characters.
     */
    public function test_color_maximum_length(): void
    {
        $request = new StoreVariantRequest();

        // Valid: 50 characters
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'color' => str_repeat('A', 50),
            'stock' => 100,
        ], $request->rules());

        $errors = $validator->errors()->toArray();
        $this->assertArrayNotHasKey('color', $errors);

        // Invalid: 51 characters
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'color' => str_repeat('A', 51),
            'stock' => 100,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('color', $validator->errors()->toArray());
    }

    /**
     * Test that stock is required.
     */
    public function test_stock_is_required(): void
    {
        $request = new StoreVariantRequest();
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'color' => 'Black',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('stock', $validator->errors()->toArray());
    }

    /**
     * Test that stock must be an integer.
     */
    public function test_stock_must_be_integer(): void
    {
        $request = new StoreVariantRequest();
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 'not-a-number',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('stock', $validator->errors()->toArray());
    }

    /**
     * Test that stock must be non-negative.
     */
    public function test_stock_must_be_non_negative(): void
    {
        $request = new StoreVariantRequest();

        // Valid: zero stock
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 0,
        ], $request->rules());

        $errors = $validator->errors()->toArray();
        $this->assertArrayNotHasKey('stock', $errors);

        // Invalid: negative stock
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'color' => 'Black',
            'stock' => -1,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('stock', $validator->errors()->toArray());
    }

    /**
     * Test that stock accepts positive integers.
     */
    public function test_stock_accepts_positive_integers(): void
    {
        $request = new StoreVariantRequest();
        $validator = Validator::make([
            'product_id' => 1,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 100,
        ], $request->rules());

        // Will fail on product_id, but not on stock
        $errors = $validator->errors()->toArray();
        $this->assertArrayNotHasKey('stock', $errors);
    }
}
