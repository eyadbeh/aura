<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_has_fillable_attributes()
    {
        $fillable = [
            'category_id',
            'name',
            'slug',
            'description',
            'material',
            'price',
            'is_featured',
        ];
        $product = new Product();

        $this->assertEquals($fillable, $product->getFillable());
    }

    public function test_it_casts_attributes_correctly()
    {
        $category = Category::create(['name' => 'T-Shirts']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Premium Tee',
            'slug' => 'premium-tee',
            'description' => 'A premium t-shirt',
            'material' => 'Cotton',
            'price' => 299.99,
            'is_featured' => true,
        ]);

        $this->assertIsString($product->price);
        $this->assertEquals('299.99', $product->price);
        $this->assertIsBool($product->is_featured);
        $this->assertTrue($product->is_featured);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $product->created_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $product->updated_at);
    }

    public function test_it_belongs_to_category()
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

        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertEquals($category->id, $product->category->id);
    }

    public function test_it_has_many_images()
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

        $image1 = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/product1.jpg',
        ]);

        $image2 = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/product2.jpg',
        ]);

        $this->assertCount(2, $product->images);
        $this->assertTrue($product->images->contains($image1));
        $this->assertTrue($product->images->contains($image2));
    }

    public function test_it_has_many_variants()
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
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $variant2 = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'White',
            'stock' => 5,
        ]);

        $this->assertCount(2, $product->variants);
        $this->assertTrue($product->variants->contains($variant1));
        $this->assertTrue($product->variants->contains($variant2));
    }

    public function test_primary_image_returns_first_image_url()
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

        ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/first.jpg',
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/second.jpg',
        ]);

        $this->assertEquals('/images/first.jpg', $product->primaryImage());
    }

    public function test_primary_image_returns_placeholder_when_no_images()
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

        $this->assertEquals('/images/placeholder.jpg', $product->primaryImage());
    }

    public function test_available_sizes_returns_unique_sizes_with_stock()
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

        // Variants with stock
        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'White',
            'stock' => 5,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Black',
            'stock' => 8,
        ]);

        // Variant without stock (should be excluded)
        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'XL',
            'color' => 'Red',
            'stock' => 0,
        ]);

        $availableSizes = $product->availableSizes();

        $this->assertCount(2, $availableSizes);
        $this->assertTrue($availableSizes->contains('M'));
        $this->assertTrue($availableSizes->contains('L'));
        $this->assertFalse($availableSizes->contains('XL'));
    }

    public function test_available_colors_returns_unique_colors_with_stock()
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

        // Variants with stock
        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Black',
            'stock' => 5,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'White',
            'stock' => 8,
        ]);

        // Variant without stock (should be excluded)
        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Red',
            'stock' => 0,
        ]);

        $availableColors = $product->availableColors();

        $this->assertCount(2, $availableColors);
        $this->assertTrue($availableColors->contains('Black'));
        $this->assertTrue($availableColors->contains('White'));
        $this->assertFalse($availableColors->contains('Red'));
    }
}
