<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Repositories\ProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->repository = new ProductRepository();
    Customer::factory()->create(['id' => 1]);
});

test('it finds product by slug with eager loaded relationships', function () {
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
        'image_url' => '/images/tee.jpg',
    ]);

    ProductVariant::create([
        'product_id' => $product->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    $result = $this->repository->findBySlug('premium-tee');

    expect($result)->not->toBeNull()
        ->and($result->slug)->toBe('premium-tee')
        ->and($result->relationLoaded('category'))->toBeTrue()
        ->and($result->relationLoaded('images'))->toBeTrue()
        ->and($result->relationLoaded('variants'))->toBeTrue()
        ->and($result->images)->toHaveCount(1)
        ->and($result->variants)->toHaveCount(1);
});

test('it returns null when slug not found', function () {
    $result = $this->repository->findBySlug('non-existent-slug');

    expect($result)->toBeNull();
});

test('it gets featured products with limit', function () {
    Product::create([
        'name' => 'Featured 1',
        'slug' => 'featured-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => true,
    ]);

    Product::create([
        'name' => 'Featured 2',
        'slug' => 'featured-2',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 200.00,
        'is_featured' => true,
    ]);

    Product::create([
        'name' => 'Not Featured',
        'slug' => 'not-featured',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    $result = $this->repository->getFeatured(8);

    expect($result)->toHaveCount(2)
        ->and($result->every(fn($p) => $p->is_featured))->toBeTrue()
        ->and($result->first()->relationLoaded('images'))->toBeTrue()
        ->and($result->first()->relationLoaded('variants'))->toBeTrue();
});

test('it respects featured products limit', function () {
    for ($i = 1; $i <= 10; $i++) {
        Product::create([
            'name' => "Featured $i",
            'slug' => "featured-$i",
            'description' => 'Test',
            'material' => 'Cotton',
            'price' => 100.00,
            'is_featured' => true,
        ]);
    }

    $result = $this->repository->getFeatured(5);

    expect($result)->toHaveCount(5);
});

test('it gets new arrivals ordered by creation date', function () {
    $product1 = Product::create([
        'name' => 'Old Product',
        'slug' => 'old-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
        'created_at' => now()->subDays(10),
    ]);

    $product2 = Product::create([
        'name' => 'New Product',
        'slug' => 'new-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 200.00,
        'is_featured' => false,
        'created_at' => now()->subDays(1),
    ]);

    $product3 = Product::create([
        'name' => 'Newest Product',
        'slug' => 'newest-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
        'created_at' => now(),
    ]);

    $result = $this->repository->getNewArrivals(8);

    expect($result)->toHaveCount(3)
        ->and($result->first()->slug)->toBe('newest-product')
        ->and($result->last()->slug)->toBe('old-product')
        ->and($result->first()->relationLoaded('images'))->toBeTrue()
        ->and($result->first()->relationLoaded('variants'))->toBeTrue();
});

test('it respects new arrivals limit', function () {
    for ($i = 1; $i <= 10; $i++) {
        Product::create([
            'name' => "Product $i",
            'slug' => "product-$i",
            'description' => 'Test',
            'material' => 'Cotton',
            'price' => 100.00,
            'is_featured' => false,
        ]);
    }

    $result = $this->repository->getNewArrivals(8);

    expect($result)->toHaveCount(8);
});

test('it filters products by size with positive stock', function () {
    $product1 = Product::create([
        'name' => 'Product 1',
        'slug' => 'product-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product1->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    $product2 = Product::create([
        'name' => 'Product 2',
        'slug' => 'product-2',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 200.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product2->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $product3 = Product::create([
        'name' => 'Product 3',
        'slug' => 'product-3',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product3->id,
        'size' => 'M',
        'color' => 'Red',
        'stock' => 0, // Out of stock
    ]);

    $result = $this->repository->getFiltered(['size' => 'M'], 12);

    expect($result)->toHaveCount(1)
        ->and($result->first()->slug)->toBe('product-1');
});

test('it filters products by color with positive stock', function () {
    $product1 = Product::create([
        'name' => 'Product 1',
        'slug' => 'product-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product1->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    $product2 = Product::create([
        'name' => 'Product 2',
        'slug' => 'product-2',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 200.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product2->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $product3 = Product::create([
        'name' => 'Product 3',
        'slug' => 'product-3',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product3->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 0, // Out of stock
    ]);

    $result = $this->repository->getFiltered(['color' => 'Black'], 12);

    expect($result)->toHaveCount(1)
        ->and($result->first()->slug)->toBe('product-1');
});

test('it filters products by price range', function () {
    Product::create([
        'name' => 'Cheap Product',
        'slug' => 'cheap-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 50.00,
        'is_featured' => false,
    ]);

    Product::create([
        'name' => 'Mid Product',
        'slug' => 'mid-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    Product::create([
        'name' => 'Expensive Product',
        'slug' => 'expensive-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 300.00,
        'is_featured' => false,
    ]);

    $result = $this->repository->getFiltered([
        'min_price' => 100.00,
        'max_price' => 200.00,
    ], 12);

    expect($result)->toHaveCount(1)
        ->and($result->first()->slug)->toBe('mid-product');
});

test('it filters products by minimum price only', function () {
    Product::create([
        'name' => 'Cheap Product',
        'slug' => 'cheap-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 50.00,
        'is_featured' => false,
    ]);

    Product::create([
        'name' => 'Mid Product',
        'slug' => 'mid-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    Product::create([
        'name' => 'Expensive Product',
        'slug' => 'expensive-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 300.00,
        'is_featured' => false,
    ]);

    $result = $this->repository->getFiltered(['min_price' => 100.00], 12);

    expect($result)->toHaveCount(2);
});

test('it filters products by maximum price only', function () {
    Product::create([
        'name' => 'Cheap Product',
        'slug' => 'cheap-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 50.00,
        'is_featured' => false,
    ]);

    Product::create([
        'name' => 'Mid Product',
        'slug' => 'mid-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    Product::create([
        'name' => 'Expensive Product',
        'slug' => 'expensive-product',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 300.00,
        'is_featured' => false,
    ]);

    $result = $this->repository->getFiltered(['max_price' => 200.00], 12);

    expect($result)->toHaveCount(2);
});

test('it applies multiple filters simultaneously', function () {
    $product1 = Product::create([
        'name' => 'Product 1',
        'slug' => 'product-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product1->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    $product2 = Product::create([
        'name' => 'Product 2',
        'slug' => 'product-2',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 200.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product2->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 5,
    ]);

    $product3 = Product::create([
        'name' => 'Product 3',
        'slug' => 'product-3',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    ProductVariant::create([
        'product_id' => $product3->id,
        'size' => 'L',
        'color' => 'Black',
        'stock' => 8,
    ]);

    $result = $this->repository->getFiltered([
        'size' => 'M',
        'color' => 'Black',
        'min_price' => 50.00,
        'max_price' => 150.00,
    ], 12);

    expect($result)->toHaveCount(1)
        ->and($result->first()->slug)->toBe('product-1');
});

test('it paginates filtered results', function () {
    for ($i = 1; $i <= 15; $i++) {
        Product::create([
            'name' => "Product $i",
            'slug' => "product-$i",
            'description' => 'Test',
            'material' => 'Cotton',
            'price' => 100.00,
            'is_featured' => false,
        ]);
    }

    $result = $this->repository->getFiltered([], 12);

    expect($result)->toHaveCount(12)
        ->and($result->total())->toBe(15)
        ->and($result->lastPage())->toBe(2);
});

test('it gets related products from same category', function () {
    $category1 = Category::create(['name' => 'T-Shirts']);
    $category2 = Category::create(['name' => 'Hoodies']);

    $product1 = Product::create([
        'category_id' => $category1->id,
        'name' => 'Product 1',
        'slug' => 'product-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
    ]);

    $product2 = Product::create([
        'category_id' => $category1->id,
        'name' => 'Product 2',
        'slug' => 'product-2',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 200.00,
        'is_featured' => false,
    ]);

    $product3 = Product::create([
        'category_id' => $category1->id,
        'name' => 'Product 3',
        'slug' => 'product-3',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    $product4 = Product::create([
        'category_id' => $category2->id,
        'name' => 'Product 4',
        'slug' => 'product-4',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 250.00,
        'is_featured' => false,
    ]);

    $result = $this->repository->getRelated($product1, 4);

    expect($result)->toHaveCount(2)
        ->and($result->contains('id', $product1->id))->toBeFalse()
        ->and($result->contains('id', $product2->id))->toBeTrue()
        ->and($result->contains('id', $product3->id))->toBeTrue()
        ->and($result->contains('id', $product4->id))->toBeFalse()
        ->and($result->first()->relationLoaded('images'))->toBeTrue()
        ->and($result->first()->relationLoaded('variants'))->toBeTrue();
});

test('it respects related products limit', function () {
    $category = Category::create(['name' => 'T-Shirts']);

    $product1 = Product::create([
        'category_id' => $category->id,
        'name' => 'Product 1',
        'slug' => 'product-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
    ]);

    for ($i = 2; $i <= 10; $i++) {
        Product::create([
            'category_id' => $category->id,
            'name' => "Product $i",
            'slug' => "product-$i",
            'description' => 'Test',
            'material' => 'Cotton',
            'price' => 100.00,
            'is_featured' => false,
        ]);
    }

    $result = $this->repository->getRelated($product1, 4);

    expect($result)->toHaveCount(4);
});

test('it returns empty collection when no related products', function () {
    $category = Category::create(['name' => 'T-Shirts']);

    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Product 1',
        'slug' => 'product-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
    ]);

    $result = $this->repository->getRelated($product, 4);

    expect($result)->toHaveCount(0);
});

test('it gets best sellers ranked by quantity sold', function () {
    $product1 = Product::create([
        'name' => 'Product 1',
        'slug' => 'product-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
    ]);

    $variant1 = ProductVariant::create([
        'product_id' => $product1->id,
        'size' => 'M',
        'color' => 'Black',
        'stock' => 10,
    ]);

    $product2 = Product::create([
        'name' => 'Product 2',
        'slug' => 'product-2',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 200.00,
        'is_featured' => false,
    ]);

    $variant2 = ProductVariant::create([
        'product_id' => $product2->id,
        'size' => 'L',
        'color' => 'White',
        'stock' => 5,
    ]);

    $product3 = Product::create([
        'name' => 'Product 3',
        'slug' => 'product-3',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 150.00,
        'is_featured' => false,
    ]);

    $variant3 = ProductVariant::create([
        'product_id' => $product3->id,
        'size' => 'S',
        'color' => 'Red',
        'stock' => 8,
    ]);

    // Create orders with different quantities
    $order1 = Order::create([
        'customer_id' => 1,
        'total_price' => 500.00,
        'payment_method' => 'cod',
        'payment_status' => 'paid',
        'order_status' => 'delivered',
        'shipping_fee' => 50.00,
        'discount_amount' => 0.00,
        'subtotal' => 450.00,
    ]);

    OrderItem::create([
        'order_id' => $order1->id,
        'product_id' => $product1->id,
        'variant_id' => $variant1->id,
        'quantity' => 5,
        'price' => 100.00,
    ]);

    OrderItem::create([
        'order_id' => $order1->id,
        'product_id' => $product2->id,
        'variant_id' => $variant2->id,
        'quantity' => 10,
        'price' => 200.00,
    ]);

    OrderItem::create([
        'order_id' => $order1->id,
        'product_id' => $product3->id,
        'variant_id' => $variant3->id,
        'quantity' => 2,
        'price' => 150.00,
    ]);

    $result = $this->repository->getBestSellers(10);

    expect($result)->toHaveCount(3)
        ->and($result->first()->slug)->toBe('product-2')
        ->and($result->get(1)->slug)->toBe('product-1')
        ->and($result->last()->slug)->toBe('product-3')
        ->and($result->first()->relationLoaded('images'))->toBeTrue()
        ->and($result->first()->relationLoaded('variants'))->toBeTrue();
});

test('it respects best sellers limit', function () {
    for ($i = 1; $i <= 15; $i++) {
        $product = Product::create([
            'name' => "Product $i",
            'slug' => "product-$i",
            'description' => 'Test',
            'material' => 'Cotton',
            'price' => 100.00,
            'is_featured' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $order = Order::create([
            'customer_id' => 1,
            'total_price' => 150.00,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'order_status' => 'delivered',
            'shipping_fee' => 50.00,
            'discount_amount' => 0.00,
            'subtotal' => 100.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => $i,
            'price' => 100.00,
        ]);
    }

    $result = $this->repository->getBestSellers(10);

    expect($result)->toHaveCount(10);
});

test('it returns products when no best sellers exist', function () {
    Product::create([
        'name' => 'Product 1',
        'slug' => 'product-1',
        'description' => 'Test',
        'material' => 'Cotton',
        'price' => 100.00,
        'is_featured' => false,
    ]);

    $result = $this->repository->getBestSellers(10);

    expect($result)->toHaveCount(1);
});
