<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariantModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_has_fillable_attributes()
    {
        $fillable = ['product_id', 'size', 'color', 'stock'];
        $variant = new ProductVariant();

        $this->assertEquals($fillable, $variant->getFillable());
    }

    public function test_it_casts_stock_to_integer()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => '10',
        ]);

        $this->assertIsInt($variant->stock);
        $this->assertEquals(10, $variant->stock);
    }

    public function test_it_does_not_use_timestamps()
    {
        $variant = new ProductVariant();

        $this->assertFalse($variant->timestamps);
    }

    public function test_it_belongs_to_product()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $this->assertInstanceOf(Product::class, $variant->product);
        $this->assertEquals($product->id, $variant->product->id);
    }

    public function test_it_can_create_variant_with_valid_data()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'White',
            'stock' => 15,
        ]);

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'White',
            'stock' => 15,
        ]);
    }

    public function test_is_in_stock_returns_true_when_stock_is_positive()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 5,
        ]);

        $this->assertTrue($variant->isInStock());
    }

    public function test_is_in_stock_returns_false_when_stock_is_zero()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 0,
        ]);

        $this->assertFalse($variant->isInStock());
    }

    public function test_has_stock_returns_true_when_sufficient_stock_available()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $this->assertTrue($variant->hasStock(5));
        $this->assertTrue($variant->hasStock(10));
    }

    public function test_has_stock_returns_false_when_insufficient_stock()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 5,
        ]);

        $this->assertFalse($variant->hasStock(6));
        $this->assertFalse($variant->hasStock(10));
    }

    public function test_multiple_variants_can_belong_to_same_product()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $variant1 = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'S',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $variant2 = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 15,
        ]);

        $variant3 = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'White',
            'stock' => 8,
        ]);

        $this->assertCount(3, $product->variants);
        $this->assertEquals($product->id, $variant1->product_id);
        $this->assertEquals($product->id, $variant2->product_id);
        $this->assertEquals($product->id, $variant3->product_id);
    }

    public function test_variants_with_same_size_and_color_can_exist_for_different_products()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product1 = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee 1',
            'slug' => 'premium-tee-1',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => false,
        ]);

        $product2 = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee 2',
            'slug' => 'premium-tee-2',
            'description' => 'Another premium t-shirt',
            'material' => 'Cotton',
            'price' => 349.99,
            'is_featured' => false,
        ]);

        $variant1 = ProductVariant::create([
            'product_id' => $product1->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $variant2 = ProductVariant::create([
            'product_id' => $product2->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 15,
        ]);

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product1->id,
            'size' => 'M',
            'color' => 'Black',
        ]);

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product2->id,
            'size' => 'M',
            'color' => 'Black',
        ]);

        $this->assertNotEquals($variant1->id, $variant2->id);
    }
}

