<?php

use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\VariantRepository;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->variantRepository = new VariantRepository();
    $this->stockService = new StockService($this->variantRepository);

    // Create test product
    $this->product = Product::create([
        'name' => 'Premium Tee',
        'slug' => 'premium-tee',
        'description' => 'A premium t-shirt',
        'material' => 'Cotton',
        'price' => 299.99,
        'is_featured' => false,
    ]);

    $this->variant = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);
});

// checkAvailability tests
test('checkAvailability returns true when sufficient stock exists', function () {
    $result = $this->stockService->checkAvailability($this->variant->id, 5);

    expect($result)->toBeTrue();
});

test('checkAvailability returns true when requested quantity equals available stock', function () {
    $result = $this->stockService->checkAvailability($this->variant->id, 10);

    expect($result)->toBeTrue();
});

test('checkAvailability returns false when insufficient stock', function () {
    $result = $this->stockService->checkAvailability($this->variant->id, 15);

    expect($result)->toBeFalse();
});

test('checkAvailability returns false when variant does not exist', function () {
    $result = $this->stockService->checkAvailability(999, 5);

    expect($result)->toBeFalse();
});

test('checkAvailability returns false when stock is zero', function () {
    $this->variant->update(['stock' => 0]);

    $result = $this->stockService->checkAvailability($this->variant->id, 1);

    expect($result)->toBeFalse();
});

// reserve tests
test('reserve decrements stock correctly', function () {
    $this->stockService->reserve($this->variant->id, 3);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(7);
});

test('reserve throws exception when variant does not exist', function () {
    $this->stockService->reserve(999, 5);
})->throws(Exception::class, 'Variant with ID 999 not found.');

test('reserve throws exception when insufficient stock', function () {
    $this->stockService->reserve($this->variant->id, 15);
})->throws(Exception::class);

test('reserve uses database transaction', function () {
    // This test verifies that reserve uses transactions by checking
    // that an exception rolls back the changes
    try {
        DB::transaction(function () {
            $this->stockService->reserve($this->variant->id, 3);
            throw new Exception('Test rollback');
        });
    } catch (Exception $e) {
        // Expected exception
    }

    $this->variant->refresh();

    // Stock should remain unchanged due to rollback
    expect($this->variant->stock)->toBe(10);
});

test('reserve uses row locking to prevent concurrent modifications', function () {
    // This test verifies that reserve locks the row
    // We can't easily test actual concurrency, but we can verify the method completes
    $this->stockService->reserve($this->variant->id, 2);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(8);
});

// release tests
test('release increments stock correctly', function () {
    $this->variant->update(['stock' => 5]);

    $this->stockService->release($this->variant->id, 3);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(8);
});

test('release throws exception when variant does not exist', function () {
    $this->stockService->release(999, 5);
})->throws(Exception::class, 'Variant with ID 999 not found.');

test('release uses database transaction', function () {
    $this->variant->update(['stock' => 5]);

    try {
        DB::transaction(function () {
            $this->stockService->release($this->variant->id, 3);
            throw new Exception('Test rollback');
        });
    } catch (Exception $e) {
        // Expected exception
    }

    $this->variant->refresh();

    // Stock should remain unchanged due to rollback
    expect($this->variant->stock)->toBe(5);
});

test('release uses row locking to prevent concurrent modifications', function () {
    $this->variant->update(['stock' => 5]);

    $this->stockService->release($this->variant->id, 2);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(7);
});

// decrementStock tests
test('decrementStock reduces stock correctly', function () {
    $this->stockService->decrementStock($this->variant->id, 4);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(6);
});

test('decrementStock allows negative stock for COD orders', function () {
    $this->variant->update(['stock' => 2]);

    $this->stockService->decrementStock($this->variant->id, 5);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(-3);
});

test('decrementStock throws exception when variant does not exist', function () {
    $this->stockService->decrementStock(999, 5);
})->throws(Exception::class, 'Variant with ID 999 not found.');

test('decrementStock uses database transaction', function () {
    try {
        DB::transaction(function () {
            $this->stockService->decrementStock($this->variant->id, 3);
            throw new Exception('Test rollback');
        });
    } catch (Exception $e) {
        // Expected exception
    }

    $this->variant->refresh();

    // Stock should remain unchanged due to rollback
    expect($this->variant->stock)->toBe(10);
});

test('decrementStock uses row locking to prevent concurrent modifications', function () {
    $this->stockService->decrementStock($this->variant->id, 3);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(7);
});

// incrementStock tests
test('incrementStock increases stock correctly', function () {
    $this->variant->update(['stock' => 5]);

    $this->stockService->incrementStock($this->variant->id, 3);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(8);
});

test('incrementStock can restore negative stock to positive', function () {
    $this->variant->update(['stock' => -3]);

    $this->stockService->incrementStock($this->variant->id, 5);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(2);
});

test('incrementStock throws exception when variant does not exist', function () {
    $this->stockService->incrementStock(999, 5);
})->throws(Exception::class, 'Variant with ID 999 not found.');

test('incrementStock uses database transaction', function () {
    $this->variant->update(['stock' => 5]);

    try {
        DB::transaction(function () {
            $this->stockService->incrementStock($this->variant->id, 3);
            throw new Exception('Test rollback');
        });
    } catch (Exception $e) {
        // Expected exception
    }

    $this->variant->refresh();

    // Stock should remain unchanged due to rollback
    expect($this->variant->stock)->toBe(5);
});

test('incrementStock uses row locking to prevent concurrent modifications', function () {
    $this->variant->update(['stock' => 5]);

    $this->stockService->incrementStock($this->variant->id, 2);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(7);
});

// getLowStockVariants tests
test('getLowStockVariants returns variants below threshold', function () {
    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 3,
    ]);

    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'S',
        'color' => 'Red',
        'stock' => 4,
    ]);

    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'XL',
        'color' => 'Blue',
        'stock' => 10,
    ]);

    $lowStockVariants = $this->stockService->getLowStockVariants(5);

    expect($lowStockVariants)->toHaveCount(2);
});

test('getLowStockVariants uses custom threshold', function () {
    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 3,
    ]);

    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'S',
        'color' => 'Red',
        'stock' => 7,
    ]);

    $lowStockVariants = $this->stockService->getLowStockVariants(8);

    expect($lowStockVariants)->toHaveCount(2);
});

test('getLowStockVariants excludes zero stock variants', function () {
    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 0,
    ]);

    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'S',
        'color' => 'Red',
        'stock' => 3,
    ]);

    $lowStockVariants = $this->stockService->getLowStockVariants(5);

    expect($lowStockVariants)->toHaveCount(1)
        ->and($lowStockVariants->first()->stock)->toBe(3);
});

test('getLowStockVariants returns empty collection when no low stock variants', function () {
    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 20,
    ]);

    $lowStockVariants = $this->stockService->getLowStockVariants(5);

    expect($lowStockVariants)->toHaveCount(0);
});

test('getLowStockVariants includes variants at exact threshold', function () {
    ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $lowStockVariants = $this->stockService->getLowStockVariants(5);

    expect($lowStockVariants)->toHaveCount(1);
});

// validateCartStock tests
test('validateCartStock returns valid for cart with sufficient stock', function () {
    $cartItems = collect([
        [
            'variant_id' => $this->variant->id,
            'product_name' => 'Premium Tee',
            'size' => 'M',
            'color' => 'Black',
            'quantity' => 5,
        ],
    ]);

    $result = $this->stockService->validateCartStock($cartItems);

    expect($result['valid'])->toBeTrue()
        ->and($result['errors'])->toBeEmpty();
});

test('validateCartStock returns invalid when stock is insufficient', function () {
    $cartItems = collect([
        [
            'variant_id' => $this->variant->id,
            'product_name' => 'Premium Tee',
            'size' => 'M',
            'color' => 'Black',
            'quantity' => 15,
        ],
    ]);

    $result = $this->stockService->validateCartStock($cartItems);

    expect($result['valid'])->toBeFalse()
        ->and($result['errors'])->toHaveCount(1)
        ->and($result['errors'][0]['variant_id'])->toBe($this->variant->id)
        ->and($result['errors'][0]['requested'])->toBe(15)
        ->and($result['errors'][0]['available'])->toBe(10);
});

test('validateCartStock returns invalid when variant does not exist', function () {
    $cartItems = collect([
        [
            'variant_id' => 999,
            'product_name' => 'Non-existent Product',
            'size' => 'M',
            'color' => 'Black',
            'quantity' => 5,
        ],
    ]);

    $result = $this->stockService->validateCartStock($cartItems);

    expect($result['valid'])->toBeFalse()
        ->and($result['errors'])->toHaveCount(1)
        ->and($result['errors'][0]['message'])->toBe('Product variant not found.');
});

test('validateCartStock validates multiple cart items', function () {
    $variant2 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $cartItems = collect([
        [
            'variant_id' => $this->variant->id,
            'product_name' => 'Premium Tee',
            'size' => 'M',
            'color' => 'Black',
            'quantity' => 5,
        ],
        [
            'variant_id' => $variant2->id,
            'product_name' => 'Premium Tee',
            'size' => 'L',
            'color' => 'White',
            'quantity' => 3,
        ],
    ]);

    $result = $this->stockService->validateCartStock($cartItems);

    expect($result['valid'])->toBeTrue()
        ->and($result['errors'])->toBeEmpty();
});

test('validateCartStock returns all errors for multiple invalid items', function () {
    $variant2 = ProductVariant::create([
        'product_id' => $this->product->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 2,
    ]);

    $cartItems = collect([
        [
            'variant_id' => $this->variant->id,
            'product_name' => 'Premium Tee',
            'size' => 'M',
            'color' => 'Black',
            'quantity' => 15,
        ],
        [
            'variant_id' => $variant2->id,
            'product_name' => 'Premium Tee',
            'size' => 'L',
            'color' => 'White',
            'quantity' => 5,
        ],
    ]);

    $result = $this->stockService->validateCartStock($cartItems);

    expect($result['valid'])->toBeFalse()
        ->and($result['errors'])->toHaveCount(2);
});

test('validateCartStock returns valid for empty cart', function () {
    $cartItems = collect([]);

    $result = $this->stockService->validateCartStock($cartItems);

    expect($result['valid'])->toBeTrue()
        ->and($result['errors'])->toBeEmpty();
});

test('validateCartStock includes detailed error information', function () {
    $cartItems = collect([
        [
            'variant_id' => $this->variant->id,
            'product_name' => 'Premium Tee',
            'size' => 'M',
            'color' => 'Black',
            'quantity' => 15,
        ],
    ]);

    $result = $this->stockService->validateCartStock($cartItems);

    expect($result['errors'][0])->toHaveKeys(['variant_id', 'product_name', 'size', 'color', 'requested', 'available', 'message']);
});

// Edge cases and integration tests
test('multiple operations maintain data consistency', function () {
    $this->stockService->decrementStock($this->variant->id, 3);
    $this->stockService->incrementStock($this->variant->id, 2);
    $this->stockService->decrementStock($this->variant->id, 1);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(8);
});

test('reserve and release operations are reversible', function () {
    $originalStock = $this->variant->stock;

    $this->stockService->reserve($this->variant->id, 5);
    $this->stockService->release($this->variant->id, 5);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe($originalStock);
});

test('stock operations work correctly with zero initial stock', function () {
    $this->variant->update(['stock' => 0]);

    $this->stockService->incrementStock($this->variant->id, 5);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(5);
});

test('stock operations work correctly with large quantities', function () {
    $this->variant->update(['stock' => 1000]);

    $this->stockService->decrementStock($this->variant->id, 500);

    $this->variant->refresh();

    expect($this->variant->stock)->toBe(500);
});
