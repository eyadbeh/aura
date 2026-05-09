<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_has_fillable_attributes()
    {
        $fillable = ['name'];
        $category = new Category();

        $this->assertEquals($fillable, $category->getFillable());
    }

    public function test_it_can_create_category()
    {
        $category = Category::create([
            'name' => 'Premium T-Shirts',
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Premium T-Shirts',
        ]);
    }

    public function test_it_has_many_products()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product1 = Product::create([
            'category_id' => $category->id,
            'name' => 'Product 1',
            'slug' => 'product-1',
            'description' => 'Description',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $product2 = Product::create([
            'category_id' => $category->id,
            'name' => 'Product 2',
            'slug' => 'product-2',
            'description' => 'Description',
            'material' => 'Cotton',
            'price' => 399.99,
            'is_featured' => false,
        ]);

        $this->assertCount(2, $category->products);
        $this->assertTrue($category->products->contains($product1));
        $this->assertTrue($category->products->contains($product2));
    }
}
