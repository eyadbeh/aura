<?php

namespace Tests\Unit;

use App\Http\Requests\Admin\StoreProductRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreProductRequestTest extends TestCase
{
    /**
     * Test that valid product data passes validation.
     */
    public function test_valid_product_data_passes_validation(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'description' => 'A high-quality cotton t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => true,
        ], $request->rules());

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that product name is required.
     */
    public function test_product_name_is_required(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'price' => 299.99,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /**
     * Test that product name must be at least 3 characters.
     */
    public function test_product_name_minimum_length(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'AB',
            'price' => 299.99,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /**
     * Test that product name must not exceed 255 characters.
     */
    public function test_product_name_maximum_length(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => str_repeat('A', 256),
            'price' => 299.99,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /**
     * Test that product price is required.
     */
    public function test_product_price_is_required(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('price', $validator->errors()->toArray());
    }

    /**
     * Test that product price must be numeric.
     */
    public function test_product_price_must_be_numeric(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 'not-a-number',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('price', $validator->errors()->toArray());
    }

    /**
     * Test that product price must be positive.
     */
    public function test_product_price_must_be_positive(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => -10.00,
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('price', $validator->errors()->toArray());
    }

    /**
     * Test that product price can be zero.
     */
    public function test_product_price_can_be_zero(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 0,
        ], $request->rules());

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that product price must have at most 2 decimal places.
     */
    public function test_product_price_decimal_places(): void
    {
        $request = new StoreProductRequest();

        // Valid: 2 decimal places
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 299.99,
        ], $request->rules());
        $this->assertFalse($validator->fails());

        // Valid: 1 decimal place
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 299.9,
        ], $request->rules());
        $this->assertFalse($validator->fails());

        // Valid: no decimal places
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 299,
        ], $request->rules());
        $this->assertFalse($validator->fails());

        // Invalid: 3 decimal places
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 299.999,
        ], $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('price', $validator->errors()->toArray());
    }

    /**
     * Test that description is optional.
     */
    public function test_description_is_optional(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 299.99,
        ], $request->rules());

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that material is optional.
     */
    public function test_material_is_optional(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 299.99,
        ], $request->rules());

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that is_featured is optional and defaults to false.
     */
    public function test_is_featured_is_optional(): void
    {
        $request = new StoreProductRequest();
        $validator = Validator::make([
            'name' => 'Premium Cotton T-Shirt',
            'price' => 299.99,
        ], $request->rules());

        $this->assertFalse($validator->fails());
    }
}
