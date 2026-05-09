<?php

namespace Tests\Unit;

use App\DTOs\CheckoutDTO;
use App\DTOs\PaymentResponseDTO;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\CustomerRepository;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ShippingService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    private CheckoutService $checkoutService;
    private CartService $cartService;
    private StockService $stockService;
    private PaymentService $paymentService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cartService = $this->app->make(CartService::class);
        $this->stockService = $this->app->make(StockService::class);
        $this->paymentService = $this->app->make(PaymentService::class);

        $customerRepo = $this->app->make(CustomerRepository::class);
        $orderService = $this->app->make(OrderService::class);
        $shippingService = $this->app->make(ShippingService::class);

        $this->checkoutService = new CheckoutService(
            $customerRepo,
            $orderService,
            $this->paymentService,
            $this->stockService,
            $this->cartService,
            $shippingService
        );
    }

    public function test_process_checkout_with_cod_creates_order_and_decrements_stock(): void
    {
        // Arrange
        $product = Product::factory()->create(['price' => 100.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        // Add item to cart
        $this->cartService->add($variant->id, 2);

        $checkoutData = new CheckoutDTO(
            fullName: 'John Doe',
            phone: '01234567890',
            address: '123 Test Street',
            city: 'Cairo',
            notes: 'Test order',
            paymentMethod: 'cod',
            discountCode: null
        );

        // Act
        $order = $this->checkoutService->processCheckout($checkoutData);

        // Assert
        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals('cod', $order->payment_method);
        $this->assertEquals('pending', $order->payment_status);
        $this->assertEquals('pending', $order->order_status);
        $this->assertEquals(200.00, $order->subtotal);
        $this->assertEquals(50.00, $order->shipping_fee);
        $this->assertEquals(250.00, $order->total_price);

        // Verify stock was decremented
        $variant->refresh();
        $this->assertEquals(8, $variant->stock); // 10 - 2

        // Verify cart was cleared
        $this->assertCount(0, $this->cartService->getItems());

        // Verify customer was created
        $customer = Customer::where('phone', '01234567890')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('John Doe', $customer->full_name);
    }

    public function test_process_checkout_with_existing_customer_reuses_record(): void
    {
        // Arrange
        $existingCustomer = Customer::factory()->create([
            'phone' => '01234567890',
            'full_name' => 'Old Name',
        ]);

        $product = Product::factory()->create(['price' => 100.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        $this->cartService->add($variant->id, 1);

        $checkoutData = new CheckoutDTO(
            fullName: 'New Name',
            phone: '01234567890',
            address: '123 Test Street',
            city: 'Cairo',
            notes: null,
            paymentMethod: 'cod',
            discountCode: null
        );

        // Act
        $order = $this->checkoutService->processCheckout($checkoutData);

        // Assert
        $this->assertEquals($existingCustomer->id, $order->customer_id);

        // Verify customer info was updated
        $existingCustomer->refresh();
        $this->assertEquals('New Name', $existingCustomer->full_name);

        // Verify only one customer record exists
        $this->assertEquals(1, Customer::where('phone', '01234567890')->count());
    }

    public function test_process_checkout_applies_discount_code(): void
    {
        // Arrange
        $coupon = Coupon::factory()->create([
            'code' => 'SAVE20',
            'discount_percent' => 20,
            'is_active' => true,
            'expires_at' => now()->addDays(7),
        ]);

        $product = Product::factory()->create(['price' => 100.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        $this->cartService->add($variant->id, 2);

        $checkoutData = new CheckoutDTO(
            fullName: 'John Doe',
            phone: '01234567890',
            address: '123 Test Street',
            city: 'Cairo',
            notes: null,
            paymentMethod: 'cod',
            discountCode: 'SAVE20'
        );

        // Act
        $order = $this->checkoutService->processCheckout($checkoutData);

        // Assert
        $this->assertEquals(200.00, $order->subtotal);
        $this->assertEquals(40.00, $order->discount_amount); // 20% of 200
        $this->assertEquals(50.00, $order->shipping_fee);
        $this->assertEquals(210.00, $order->total_price); // 200 + 50 - 40
    }

    public function test_process_checkout_applies_free_shipping_for_orders_over_threshold(): void
    {
        // Arrange
        $product = Product::factory()->create(['price' => 600.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        $this->cartService->add($variant->id, 2); // 1200.00 subtotal

        $checkoutData = new CheckoutDTO(
            fullName: 'John Doe',
            phone: '01234567890',
            address: '123 Test Street',
            city: 'Cairo',
            notes: null,
            paymentMethod: 'cod',
            discountCode: null
        );

        // Act
        $order = $this->checkoutService->processCheckout($checkoutData);

        // Assert
        $this->assertEquals(1200.00, $order->subtotal);
        $this->assertEquals(0.00, $order->shipping_fee); // Free shipping
        $this->assertEquals(1200.00, $order->total_price);
    }

    public function test_process_checkout_throws_exception_for_invalid_discount_code(): void
    {
        // Arrange
        $product = Product::factory()->create(['price' => 100.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        $this->cartService->add($variant->id, 1);

        $checkoutData = new CheckoutDTO(
            fullName: 'John Doe',
            phone: '01234567890',
            address: '123 Test Street',
            city: 'Cairo',
            notes: null,
            paymentMethod: 'cod',
            discountCode: 'INVALID'
        );

        // Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid discount code: INVALID');

        // Act
        $this->checkoutService->processCheckout($checkoutData);
    }

    public function test_process_checkout_throws_exception_for_expired_discount_code(): void
    {
        // Arrange
        $coupon = Coupon::factory()->create([
            'code' => 'EXPIRED',
            'discount_percent' => 10,
            'is_active' => true,
            'expires_at' => now()->subDays(1), // Expired
        ]);

        $product = Product::factory()->create(['price' => 100.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        $this->cartService->add($variant->id, 1);

        $checkoutData = new CheckoutDTO(
            fullName: 'John Doe',
            phone: '01234567890',
            address: '123 Test Street',
            city: 'Cairo',
            notes: null,
            paymentMethod: 'cod',
            discountCode: 'EXPIRED'
        );

        // Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Discount code has expired or is inactive: EXPIRED');

        // Act
        $this->checkoutService->processCheckout($checkoutData);
    }

    public function test_process_checkout_throws_exception_for_empty_cart(): void
    {
        // Arrange
        $checkoutData = new CheckoutDTO(
            fullName: 'John Doe',
            phone: '01234567890',
            address: '123 Test Street',
            city: 'Cairo',
            notes: null,
            paymentMethod: 'cod',
            discountCode: null
        );

        // Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cart is empty. Cannot process checkout.');

        // Act
        $this->checkoutService->processCheckout($checkoutData);
    }

    public function test_process_checkout_throws_exception_for_insufficient_stock(): void
    {
        // Arrange
        $product = Product::factory()->create(['price' => 100.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 5,
        ]);

        // Add item to cart with available stock
        $this->cartService->add($variant->id, 5);

        // Simulate stock reduction after adding to cart (e.g., another customer purchased)
        $variant->update(['stock' => 2]);

        $checkoutData = new CheckoutDTO(
            fullName: 'John Doe',
            phone: '01234567890',
            address: '123 Test Street',
            city: 'Cairo',
            notes: null,
            paymentMethod: 'cod',
            discountCode: null
        );

        // Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/Stock validation failed/');

        // Act
        $this->checkoutService->processCheckout($checkoutData);
    }
}
