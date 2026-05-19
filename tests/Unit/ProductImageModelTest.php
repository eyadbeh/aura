<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductImageModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_has_fillable_attributes()
    {
        $fillable = ['product_id', 'image_url', 'thumbnail_url', 'medium_url', 'large_url'];
        $productImage = new ProductImage();

        $this->assertEquals($fillable, $productImage->getFillable());
    }

    public function test_it_does_not_use_timestamps()
    {
        $productImage = new ProductImage();

        $this->assertFalse($productImage->timestamps);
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

        $image = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/product.jpg',
        ]);

        $this->assertInstanceOf(Product::class, $image->product);
        $this->assertEquals($product->id, $image->product->id);
    }

    public function test_it_can_create_product_image_with_valid_data()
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

        $image = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/storage/images/product-123.jpg',
        ]);

        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'image_url' => '/storage/images/product-123.jpg',
        ]);
    }

    public function test_multiple_images_can_belong_to_same_product()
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
            'image_url' => '/images/product-1.jpg',
        ]);

        $image2 = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/product-2.jpg',
        ]);

        $image3 = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/product-3.jpg',
        ]);

        $this->assertCount(3, $product->images);
        $this->assertEquals($product->id, $image1->product_id);
        $this->assertEquals($product->id, $image2->product_id);
        $this->assertEquals($product->id, $image3->product_id);
    }
}
