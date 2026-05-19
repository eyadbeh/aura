<?php

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Repositories\ProductRepository;
use App\Repositories\VariantRepository;
use App\Services\ImageOptimizationService;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->imageOptimizer = Mockery::mock(ImageOptimizationService::class);

    $this->productService = new ProductService(
        new ProductRepository(),
        new VariantRepository(),
        $this->imageOptimizer
    );

    // Fake storage for image tests
    Storage::fake('public');
});

test('it creates product with generated slug', function () {
    $data = [
        'name' => 'Premium Cotton Tee',
        'description' => 'High quality cotton t-shirt',
        'material' => 'Cotton',
        'price' => 299.99,
        'is_featured' => true,
    ];

    $product = $this->productService->create($data);

    expect($product->slug)->toBe('premium-cotton-tee')
        ->and($product->name)->toBe('Premium Cotton Tee');

    $this->assertDatabaseHas('products', [
        'name' => 'Premium Cotton Tee',
        'slug' => 'premium-cotton-tee',
    ]);
});

test('it generates unique slug with numeric suffix for duplicate names', function () {
    // Create first product
    $this->productService->create([
        'name' => 'Premium Tee',
        'description' => 'First tee',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    // Create second product with same name
    $product2 = $this->productService->create([
        'name' => 'Premium Tee',
        'description' => 'Second tee',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    // Create third product with same name
    $product3 = $this->productService->create([
        'name' => 'Premium Tee',
        'description' => 'Third tee',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    expect(Product::first()->slug)->toBe('premium-tee')
        ->and($product2->slug)->toBe('premium-tee-2')
        ->and($product3->slug)->toBe('premium-tee-3');
});

test('it generates url friendly slug with special characters', function () {
    $product = $this->productService->create([
        'name' => 'T-Shirt & Hoodie (Special Edition)!',
        'description' => 'Special edition',
        'material' => 'Cotton',
        'price' => 399.99,
    ]);

    // Should contain only lowercase letters, numbers, and hyphens
    expect($product->slug)->toBe('t-shirt-hoodie-special-edition')
        ->and($product->slug)->toMatch('/^[a-z0-9-]+$/');
});

test('it updates product and regenerates slug when name changes', function () {
    $product = $this->productService->create([
        'name' => 'Original Name',
        'description' => 'Description',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    expect($product->slug)->toBe('original-name');

    $updated = $this->productService->update($product, [
        'name' => 'New Name',
    ]);

    expect($updated->slug)->toBe('new-name');

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'name' => 'New Name',
        'slug' => 'new-name',
    ]);
});

test('it updates product without changing slug when name unchanged', function () {
    $product = $this->productService->create([
        'name' => 'Product Name',
        'description' => 'Original description',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    $originalSlug = $product->slug;

    $updated = $this->productService->update($product, [
        'description' => 'Updated description',
        'price' => 349.99,
    ]);

    expect($updated->slug)->toBe($originalSlug);
});

test('it deletes product with all images and variants', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    // Create images
    $image1 = ProductImage::create([
        'product_id' => $product->id,
        'image_url' => '/storage/products/test1.jpg',
    ]);
    $image2 = ProductImage::create([
        'product_id' => $product->id,
        'image_url' => '/storage/products/test2.jpg',
    ]);

    // Create variants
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

    // Create fake files in storage
    Storage::disk('public')->put('products/test1.jpg', 'fake content');
    Storage::disk('public')->put('products/test2.jpg', 'fake content');

    $result = $this->productService->delete($product);

    expect($result)->toBeTrue();

    $this->assertDatabaseMissing('products', ['id' => $product->id]);
    $this->assertDatabaseMissing('product_images', ['id' => $image1->id]);
    $this->assertDatabaseMissing('product_images', ['id' => $image2->id]);
    $this->assertDatabaseMissing('product_variants', ['id' => $variant1->id]);
    $this->assertDatabaseMissing('product_variants', ['id' => $variant2->id]);

    // Verify files were deleted
    Storage::disk('public')->assertMissing('products/test1.jpg');
    Storage::disk('public')->assertMissing('products/test2.jpg');
});

test('it adds images to product', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    $image1 = UploadedFile::fake()->image('product1.jpg');
    $image2 = UploadedFile::fake()->image('product2.png');

    // Mock the optimizer to return fake paths
    $this->imageOptimizer
        ->shouldReceive('optimize')
        ->twice()
        ->andReturn([
            'original' => '/storage/products/fake.webp',
            'thumbnail' => '/storage/products/optimized/fake_thumbnail.webp',
            'medium' => '/storage/products/optimized/fake_medium.webp',
            'large' => '/storage/products/optimized/fake_large.webp',
        ]);

    $this->productService->addImages($product, [$image1, $image2]);

    expect($product->fresh()->images)->toHaveCount(2);
    $this->assertDatabaseCount('product_images', 2);
});

test('it removes product image', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    $image = ProductImage::create([
        'product_id' => $product->id,
        'image_url' => '/storage/products/test.jpg',
    ]);

    // Create fake file
    Storage::disk('public')->put('products/test.jpg', 'fake content');

    $result = $this->productService->removeImage($image);

    expect($result)->toBeTrue();
    $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
    Storage::disk('public')->assertMissing('products/test.jpg');
});

test('it reorders product images', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    $image1 = ProductImage::create([
        'product_id' => $product->id,
        'image_url' => '/storage/products/image1.jpg',
    ]);
    $image2 = ProductImage::create([
        'product_id' => $product->id,
        'image_url' => '/storage/products/image2.jpg',
    ]);
    $image3 = ProductImage::create([
        'product_id' => $product->id,
        'image_url' => '/storage/products/image3.jpg',
    ]);

    // Reorder: 3, 1, 2
    $this->productService->reorderImages($product, [$image3->id, $image1->id, $image2->id]);

    $reorderedImages = $product->fresh()->images;
    expect($reorderedImages)->toHaveCount(3)
        ->and($reorderedImages[0]->image_url)->toBe('/storage/products/image3.jpg')
        ->and($reorderedImages[1]->image_url)->toBe('/storage/products/image1.jpg')
        ->and($reorderedImages[2]->image_url)->toBe('/storage/products/image2.jpg');
});

test('it adds variant to product', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    $variant = $this->productService->addVariant($product, [
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    $this->assertDatabaseHas('product_variants', [
        'product_id' => $product->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    expect($variant->size)->toBe('M')
        ->and($variant->color)->toBe('Black');
});

test('it prevents duplicate variant creation', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    // Create first variant
    $this->productService->addVariant($product, [
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    // Attempt to create duplicate
    $this->productService->addVariant($product, [
        'size' => 'M',
        'color' => 'Black',
        'stock' => 5,
    ]);
})->throws(Exception::class, 'A variant with this size and color combination already exists');

test('it updates variant', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    $updated = $this->productService->updateVariant($variant, [
        'stock' => 20,
    ]);

    expect($updated->stock)->toBe(20);
    $this->assertDatabaseHas('product_variants', [
        'id' => $variant->id,
        'stock' => 20,
    ]);
});

test('it prevents duplicate variant on update', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    // Create two variants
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

    // Attempt to update variant2 to have same size/color as variant1
    $this->productService->updateVariant($variant2, [
        'size' => 'M',
        'color' => 'Black',
    ]);
})->throws(Exception::class, 'A variant with this size and color combination already exists');

test('it deletes variant', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    $result = $this->productService->deleteVariant($variant);

    expect($result)->toBeTrue();
    $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
});

test('it generates unique image filenames', function () {
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 299.99,
    ]);

    $image1 = UploadedFile::fake()->image('same-name.jpg');
    $image2 = UploadedFile::fake()->image('same-name.jpg');

    $callCount = 0;
    $this->imageOptimizer
        ->shouldReceive('optimize')
        ->twice()
        ->andReturnUsing(function () use (&$callCount) {
            $callCount++;
            return [
                'original' => "/storage/products/unique_{$callCount}.webp",
                'thumbnail' => "/storage/products/optimized/unique_{$callCount}_thumbnail.webp",
                'medium' => "/storage/products/optimized/unique_{$callCount}_medium.webp",
                'large' => "/storage/products/optimized/unique_{$callCount}_large.webp",
            ];
        });

    $this->productService->addImages($product, [$image1, $image2]);

    $images = $product->fresh()->images;
    expect($images)->toHaveCount(2);

    // Verify filenames are different
    expect($images[0]->image_url)->not->toBe($images[1]->image_url);
});
