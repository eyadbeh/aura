<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreCategoryRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that category name is required.
     */
    public function test_category_name_is_required(): void
    {
        $request = new StoreCategoryRequest();
        $validator = Validator::make(
            ['name' => ''],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /**
     * Test that category name must be at least 2 characters.
     */
    public function test_category_name_minimum_length(): void
    {
        $request = new StoreCategoryRequest();
        $validator = Validator::make(
            ['name' => 'A'],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /**
     * Test that category name must not exceed 100 characters.
     */
    public function test_category_name_maximum_length(): void
    {
        $request = new StoreCategoryRequest();
        $validator = Validator::make(
            ['name' => str_repeat('A', 101)],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /**
     * Test that category name must be unique.
     */
    public function test_category_name_must_be_unique(): void
    {
        Category::create(['name' => 'Existing Category']);

        $request = new StoreCategoryRequest();
        $validator = Validator::make(
            ['name' => 'Existing Category'],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /**
     * Test that valid category name passes validation.
     */
    public function test_valid_category_name_passes_validation(): void
    {
        $request = new StoreCategoryRequest();
        $validator = Validator::make(
            ['name' => 'Valid Category Name'],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that category name with exactly 2 characters passes validation.
     */
    public function test_category_name_with_minimum_valid_length(): void
    {
        $request = new StoreCategoryRequest();
        $validator = Validator::make(
            ['name' => 'AB'],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    /**
     * Test that category name with exactly 100 characters passes validation.
     */
    public function test_category_name_with_maximum_valid_length(): void
    {
        $request = new StoreCategoryRequest();
        $validator = Validator::make(
            ['name' => str_repeat('A', 100)],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }
}
