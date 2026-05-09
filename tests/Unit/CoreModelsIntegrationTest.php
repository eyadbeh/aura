<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreModelsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Admin model has correct fillable attributes
     */
    public function test_admin_model_has_correct_fillable_attributes(): void
    {
        $admin = new Admin();
        $fillable = $admin->getFillable();

        $this->assertContains('name', $fillable);
        $this->assertContains('email', $fillable);
        $this->assertContains('password', $fillable);
    }

    /**
     * Test Admin model has correct hidden fields
     */
    public function test_admin_model_has_correct_hidden_fields(): void
    {
        $admin = new Admin();
        $hidden = $admin->getHidden();

        $this->assertContains('password', $hidden);
    }

    /**
     * Test Admin model has correct casts
     */
    public function test_admin_model_has_correct_casts(): void
    {
        $admin = new Admin();
        $casts = $admin->getCasts();

        $this->assertEquals('datetime', $casts['created_at']);
    }

    /**
     * Test Category model has correct fillable attributes
     */
    public function test_category_model_has_correct_fillable_attributes(): void
    {
        $category = new Category();
        $fillable = $category->getFillable();

        $this->assertContains('name', $fillable);
    }

    /**
     * Test Category has many products relationship
     */
    public function test_category_has_many_products_relationship(): void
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

    /**
     * Test Product model has correct fillable attributes
     */
    public function test_product_model_has_correct_fillable_attributes(): void
    {
        $product = new Product();
        $fillable = $product->getFillable();

        $this->assertContains('category_id', $fillable);
        $this->assertContains('name', $fillable);
        $this->assertContains('slug', $fillable);
        $this->assertContains('description', $fillable);
        $this->assertContains('material', $fillable);
        $this->assertContains('price', $fillable);
        $this->assertContains('is_featured', $fillable);
    }

    /**
     * Test Product model has correct casts
     */
    public function test_product_model_has_correct_casts(): void
    {
        $product = new Product();
        $casts = $product->getCasts();

        $this->assertEquals('decimal:2', $casts['price']);
        $this->assertEquals('boolean', $casts['is_featured']);
        $this->assertEquals('datetime', $casts['created_at']);
        $this->assertEquals('datetime', $casts['updated_at']);
    }

    /**
     * Test Product belongs to Category relationship
     */
    public function test_product_belongs_to_category_relationship(): void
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

        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertEquals($category->id, $product->category->id);
    }

    /**
     * Test Product has many images relationship
     */
    public function test_product_has_many_images_relationship(): void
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

    /**
     * Test Product has many variants relationship
     */
    public function test_product_has_many_variants_relationship(): void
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

    /**
     * Test Product primaryImage helper method returns first image
     */
    public function test_product_primary_image_returns_first_image(): void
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

        ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/product1.jpg',
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/product2.jpg',
        ]);

        $this->assertEquals('/images/product1.jpg', $product->primaryImage());
    }

    /**
     * Test Product primaryImage helper method returns placeholder when no images
     */
    public function test_product_primary_image_returns_placeholder_when_no_images(): void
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

        $this->assertEquals('/images/placeholder.jpg', $product->primaryImage());
    }

    /**
     * Test Product availableSizes helper method returns only in-stock sizes
     */
    public function test_product_available_sizes_returns_only_in_stock_sizes(): void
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

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'S',
            'color' => 'Black',
            'stock' => 10,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 0, // Out of stock
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'White',
            'stock' => 5,
        ]);

        $availableSizes = $product->availableSizes();

        $this->assertCount(2, $availableSizes);
        $this->assertTrue($availableSizes->contains('S'));
        $this->assertFalse($availableSizes->contains('M')); // Out of stock
        $this->assertTrue($availableSizes->contains('L'));
    }

    /**
     * Test Product availableColors helper method returns only in-stock colors
     */
    public function test_product_available_colors_returns_only_in_stock_colors(): void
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
            'stock' => 0, // Out of stock
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Red',
            'stock' => 5,
        ]);

        $availableColors = $product->availableColors();

        $this->assertCount(2, $availableColors);
        $this->assertTrue($availableColors->contains('Black'));
        $this->assertFalse($availableColors->contains('White')); // Out of stock
        $this->assertTrue($availableColors->contains('Red'));
    }

    /**
     * Test ProductImage model has correct fillable attributes
     */
    public function test_product_image_model_has_correct_fillable_attributes(): void
    {
        $image = new ProductImage();
        $fillable = $image->getFillable();

        $this->assertContains('product_id', $fillable);
        $this->assertContains('image_url', $fillable);
    }

    /**
     * Test ProductImage belongs to Product relationship
     */
    public function test_product_image_belongs_to_product_relationship(): void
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

        $image = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => '/images/product1.jpg',
        ]);

        $this->assertInstanceOf(Product::class, $image->product);
        $this->assertEquals($product->id, $image->product->id);
    }

    /**
     * Test ProductVariant model has correct fillable attributes
     */
    public function test_product_variant_model_has_correct_fillable_attributes(): void
    {
        $variant = new ProductVariant();
        $fillable = $variant->getFillable();

        $this->assertContains('product_id', $fillable);
        $this->assertContains('size', $fillable);
        $this->assertContains('color', $fillable);
        $this->assertContains('stock', $fillable);
    }

    /**
     * Test ProductVariant model has correct casts
     */
    public function test_product_variant_model_has_correct_casts(): void
    {
        $variant = new ProductVariant();
        $casts = $variant->getCasts();

        $this->assertEquals('integer', $casts['stock']);
    }

    /**
     * Test ProductVariant belongs to Product relationship
     */
    public function test_product_variant_belongs_to_product_relationship(): void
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

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $this->assertInstanceOf(Product::class, $variant->product);
        $this->assertEquals($product->id, $variant->product->id);
    }

    /**
     * Test ProductVariant isInStock helper method
     */
    public function test_product_variant_is_in_stock_helper_method(): void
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

        $variantInStock = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $variantOutOfStock = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'White',
            'stock' => 0,
        ]);

        $this->assertTrue($variantInStock->isInStock());
        $this->assertFalse($variantOutOfStock->isInStock());
    }

    /**
     * Test ProductVariant hasStock helper method
     */
    public function test_product_variant_has_stock_helper_method(): void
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

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $this->assertTrue($variant->hasStock(5));
        $this->assertTrue($variant->hasStock(10));
        $this->assertFalse($variant->hasStock(11));
    }
}
