<?php

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->cartService = new CartService();

    // Create test product
    $this->product = Product::create([
        'name' => 'Premium Tee',
        'slug' => 'premium-tee',
        'description' => 'A premium t-shirt',
        'material' => 'Cotton',
        'price' => 299.99,
        'is_featured' => false,
    ]);

    ProductImage::create([
        'product_id' => $this->product->id,
        'image_url' => '/images/tee.jpg',
    ]);

    $this->variant = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);
});

test('it adds a new item to empty cart', function () {
    $this->cartService->add($this->variant->id, 1);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(1)
        ->and($items->first()['variant_id'])->toBe($this->variant->id)
        ->and($items->first()['product_id'])->toBe($this->product->id)
        ->and($items->first()['quantity'])->toBe(1)
        ->and($items->first()['price'])->toBe('299.99')
        ->and($items->first()['product_name'])->toBe('Premium Tee')
        ->and($items->first()['size'])->toBe('M')
        ->and($items->first()['color'])->toBe('Black')
        ->and($items->first()['image'])->toBe('/images/tee.jpg');
});

test('it adds multiple quantity of new item to cart', function () {
    $this->cartService->add($this->variant->id, 3);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(1)
        ->and($items->first()['quantity'])->toBe(3);
});

test('it increments quantity when adding existing variant', function () {
    $this->cartService->add($this->variant->id, 1);
    $this->cartService->add($this->variant->id, 1);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(1)
        ->and($items->first()['quantity'])->toBe(2);
});

test('it caps quantity at available stock when adding', function () {
    $this->cartService->add($this->variant->id, 15);

    $items = $this->cartService->getItems();

    expect($items->first()['quantity'])->toBe(10);
});

test('it caps quantity at available stock when incrementing existing item', function () {
    $this->cartService->add($this->variant->id, 8);
    $this->cartService->add($this->variant->id, 5);

    $items = $this->cartService->getItems();

    expect($items->first()['quantity'])->toBe(10);
});

test('it updates item quantity', function () {
    $this->cartService->add($this->variant->id, 2);
    $this->cartService->update($this->variant->id, 5);

    $items = $this->cartService->getItems();

    expect($items->first()['quantity'])->toBe(5);
});

test('it caps updated quantity at available stock', function () {
    $this->cartService->add($this->variant->id, 2);
    $this->cartService->update($this->variant->id, 20);

    $items = $this->cartService->getItems();

    expect($items->first()['quantity'])->toBe(10);
});

test('it removes item when updating quantity to zero', function () {
    $this->cartService->add($this->variant->id, 2);
    $this->cartService->update($this->variant->id, 0);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(0);
});

test('it removes item when updating quantity to negative', function () {
    $this->cartService->add($this->variant->id, 2);
    $this->cartService->update($this->variant->id, -1);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(0);
});

test('it removes item from cart', function () {
    $this->cartService->add($this->variant->id, 2);
    $this->cartService->remove($this->variant->id);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(0);
});

test('it handles removing non-existent item gracefully', function () {
    $this->cartService->add($this->variant->id, 2);
    $this->cartService->remove(999);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(1);
});

test('it clears all items from cart', function () {
    $variant2 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $this->cartService->add($this->variant->id, 2);
    $this->cartService->add($variant2->id, 1);

    expect($this->cartService->getItems())->toHaveCount(2);

    $this->cartService->clear();

    expect($this->cartService->getItems())->toHaveCount(0);
});

test('it returns empty collection for empty cart', function () {
    $items = $this->cartService->getItems();

    expect($items)->toBeInstanceOf(\Illuminate\Support\Collection::class)
        ->and($items)->toHaveCount(0);
});

test('it calculates total for single item', function () {
    $this->cartService->add($this->variant->id, 2);

    $total = $this->cartService->getTotal();

    expect($total)->toBe(599.98);
});

test('it calculates total for multiple items', function () {
    $product2 = Product::create([
        'name' => 'Basic Tee',
        'slug' => 'basic-tee',
        'description' => 'A basic t-shirt',
        'material' => 'Cotton',
        'price' => 199.99,
        'is_featured' => false,
    ]);

    $variant2 = ProductVariant::create([
        'product_id' => $product2->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $this->cartService->add($this->variant->id, 2);
    $this->cartService->add($variant2->id, 3);

    $total = $this->cartService->getTotal();

    expect($total)->toBe(1199.95);
});

test('it returns zero total for empty cart', function () {
    $total = $this->cartService->getTotal();

    expect($total)->toBe(0.0);
});

test('it counts total items in cart', function () {
    $variant2 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $this->cartService->add($this->variant->id, 2);
    $this->cartService->add($variant2->id, 3);

    $count = $this->cartService->getItemCount();

    expect($count)->toBe(5);
});

test('it returns zero count for empty cart', function () {
    $count = $this->cartService->getItemCount();

    expect($count)->toBe(0);
});

test('it validates stock successfully when all items have sufficient stock', function () {
    $this->cartService->add($this->variant->id, 5);

    $isValid = $this->cartService->validateStock();

    expect($isValid)->toBeTrue();
});

test('it validates stock fails when item exceeds available stock', function () {
    $this->cartService->add($this->variant->id, 5);

    // Reduce stock after adding to cart
    $this->variant->update(['stock' => 3]);

    $isValid = $this->cartService->validateStock();

    expect($isValid)->toBeFalse();
});

test('it validates stock fails when variant is deleted', function () {
    $this->cartService->add($this->variant->id, 5);

    // Delete variant
    $this->variant->delete();

    $isValid = $this->cartService->validateStock();

    expect($isValid)->toBeFalse();
});

test('it validates stock fails when variant has zero stock', function () {
    $this->cartService->add($this->variant->id, 5);

    // Set stock to zero
    $this->variant->update(['stock' => 0]);

    $isValid = $this->cartService->validateStock();

    expect($isValid)->toBeFalse();
});

test('it validates stock successfully for empty cart', function () {
    $isValid = $this->cartService->validateStock();

    expect($isValid)->toBeTrue();
});

test('it stores cart data in session with proper structure', function () {
    $this->cartService->add($this->variant->id, 2);

    $sessionData = Session::get('cart');

    expect($sessionData)->toBeArray()
        ->and($sessionData)->toHaveKey('items')
        ->and($sessionData)->toHaveKey('updated_at')
        ->and($sessionData['items'])->toBeArray()
        ->and($sessionData['items'])->toHaveCount(1);
});

test('it updates session timestamp when cart is modified', function () {
    $this->cartService->add($this->variant->id, 1);
    $firstTimestamp = Session::get('cart')['updated_at'];

    sleep(1);

    $this->cartService->update($this->variant->id, 2);
    $secondTimestamp = Session::get('cart')['updated_at'];

    expect($secondTimestamp)->not->toBe($firstTimestamp);
});

test('it handles multiple different variants in cart', function () {
    $variant2 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 8,
    ]);

    $variant3 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'S',
        'color' => 'Red',
        'stock' => 12,
    ]);

    $this->cartService->add($this->variant->id, 2);
    $this->cartService->add($variant2->id, 3);
    $this->cartService->add($variant3->id, 1);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(3)
        ->and($this->cartService->getItemCount())->toBe(6);
});

test('it uses placeholder image when product has no images', function () {
    $product2 = Product::create([
        'name' => 'No Image Tee',
        'slug' => 'no-image-tee',
        'description' => 'A t-shirt without images',
        'material' => 'Cotton',
        'price' => 199.99,
        'is_featured' => false,
    ]);

    $variant2 = ProductVariant::create([
        'product_id' => $product2->id,
        'size' => 'M',
        'color' => 'Blue',
        'stock' => 5,
    ]);

    $this->cartService->add($variant2->id, 1);

    $items = $this->cartService->getItems();

    expect($items->first()['image'])->toBe('/images/placeholder.jpg');
});

test('it persists cart across multiple requests using session', function () {
    $this->cartService->add($this->variant->id, 3);

    // Create a new instance to simulate a new request
    $newCartService = new CartService();

    $items = $newCartService->getItems();

    expect($items)->toHaveCount(1)
        ->and($items->first()['quantity'])->toBe(3);
});

test('it removes specific item without affecting other items', function () {
    $variant2 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $this->cartService->add($this->variant->id, 2);
    $this->cartService->add($variant2->id, 3);

    $this->cartService->remove($this->variant->id);

    $items = $this->cartService->getItems();

    expect($items)->toHaveCount(1)
        ->and($items->first()['variant_id'])->toBe($variant2->id)
        ->and($items->first()['quantity'])->toBe(3);
});
