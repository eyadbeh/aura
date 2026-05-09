# Design Document: Premium T-Shirt E-Commerce Platform

## Overview

This design document specifies the technical architecture for a premium t-shirt e-commerce platform built with Laravel. The system provides a luxury shopping experience with guest checkout, Paymob payment integration, and comprehensive admin management capabilities.

### System Goals

- Deliver a frictionless guest checkout experience without user registration
- Provide real-time inventory management with variant-level stock tracking
- Integrate secure payment processing via Paymob and Cash on Delivery
- Enable comprehensive store management through an admin dashboard
- Ensure mobile-first responsive design with premium aesthetics
- Maintain high performance with sub-3-second page loads on 3G networks

### Technology Stack

**Backend Framework**: Laravel 11.x
- PHP 8.2+
- MySQL 8.0+ database
- Laravel Eloquent ORM
- Laravel Blade templating engine

**Frontend**:
- Tailwind CSS for styling
- Alpine.js for interactive components
- Vanilla JavaScript for cart management

**Payment Integration**:
- Paymob payment gateway (cards, wallets)
- Cash on Delivery (COD)

**Infrastructure**:
- Session-based cart storage
- File-based image storage with public disk
- Laravel queues for async operations
- Laravel cache for performance optimization

### Key Design Principles

1. **Guest-First Architecture**: No authentication required for shopping and checkout
2. **Variant-Centric Inventory**: Stock tracking at size/color combination level
3. **Session Persistence**: Cart data stored in server-side sessions
4. **Service Layer Pattern**: Business logic separated from controllers
5. **Repository Pattern**: Data access abstraction for testability
6. **Mobile-First Design**: Responsive layouts optimized for mobile devices
7. **Performance Optimization**: Eager loading, caching, and image optimization

---

## Architecture

### High-Level Architecture

The system follows a layered architecture pattern:

```
┌─────────────────────────────────────────────────────────┐
│                    Presentation Layer                    │
│  (Blade Views, Controllers, Form Requests, Resources)   │
└─────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────┐
│                     Service Layer                        │
│   (Business Logic, Payment Processing, Cart Management) │
└─────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────┐
│                   Repository Layer                       │
│        (Data Access, Query Building, Caching)           │
└─────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────┐
│                      Data Layer                          │
│         (Eloquent Models, Database, Sessions)           │
└─────────────────────────────────────────────────────────┘
```

### Directory Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── ProductController.php
│   │   │   ├── OrderController.php
│   │   │   ├── CategoryController.php
│   │   │   ├── CustomerController.php
│   │   │   ├── DashboardController.php
│   │   │   └── SettingsController.php
│   │   ├── CartController.php
│   │   ├── CheckoutController.php
│   │   ├── ProductController.php
│   │   └── OrderTrackingController.php
│   ├── Requests/
│   │   ├── Admin/
│   │   │   ├── StoreProductRequest.php
│   │   │   ├── UpdateProductRequest.php
│   │   │   └── StoreVariantRequest.php
│   │   ├── CheckoutRequest.php
│   │   └── OrderTrackingRequest.php
│   ├── Resources/
│   │   ├── ProductResource.php
│   │   ├── OrderResource.php
│   │   └── CustomerResource.php
│   └── Middleware/
│       └── AdminAuthentication.php
├── Services/
│   ├── CartService.php
│   ├── CheckoutService.php
│   ├── PaymentService.php
│   ├── OrderService.php
│   ├── ProductService.php
│   ├── StockService.php
│   └── ShippingService.php
├── Repositories/
│   ├── ProductRepository.php
│   ├── OrderRepository.php
│   ├── CustomerRepository.php
│   ├── CategoryRepository.php
│   └── VariantRepository.php
├── Models/
│   ├── Admin.php
│   ├── Category.php
│   ├── Product.php
│   ├── ProductImage.php
│   ├── ProductVariant.php
│   ├── Customer.php
│   ├── Order.php
│   ├── OrderItem.php
│   ├── Payment.php
│   ├── Coupon.php
│   └── Setting.php
├── DTOs/
│   ├── CartItemDTO.php
│   ├── CheckoutDTO.php
│   └── PaymentResponseDTO.php
└── Exceptions/
    ├── InsufficientStockException.php
    ├── PaymentFailedException.php
    └── InvalidDiscountCodeException.php
```

### Request Flow

#### Customer Product Browsing Flow
```
User Request → Route → ProductController
                          ↓
                    ProductService
                          ↓
                   ProductRepository
                          ↓
                    Eloquent Model
                          ↓
                   Database Query
                          ↓
                    Product Data
                          ↓
                   Blade View → Response
```

#### Checkout and Payment Flow
```
Checkout Form → CheckoutRequest (validation)
                          ↓
                  CheckoutController
                          ↓
                   CheckoutService
                    ↓           ↓
            StockService    PaymentService
                    ↓           ↓
         Validate Stock    Process Payment
                    ↓           ↓
              OrderService ← Payment Result
                    ↓
            Create Order & Items
                    ↓
           Update Stock Levels
                    ↓
              Clear Cart
                    ↓
         Redirect to Confirmation
```

### Authentication Strategy

**Admin Authentication**:
- Laravel's built-in session-based authentication
- Custom guard: `admin`
- Middleware: `auth:admin`
- Password hashing: bcrypt with cost factor 12
- Session lifetime: 24 hours

**Customer Flow**:
- No authentication required
- Session-based cart identification
- Customer records created/reused during checkout based on phone number

---

## Components and Interfaces

### 1. Cart Management Component

**CartService**

Manages shopping cart operations using Laravel sessions.

```php
class CartService
{
    public function add(int $variantId, int $quantity = 1): void
    public function update(int $variantId, int $quantity): void
    public function remove(int $variantId): void
    public function clear(): void
    public function getItems(): Collection
    public function getTotal(): float
    public function getItemCount(): int
    public function validateStock(): bool
}
```

**Cart Storage Structure** (Session):
```php
[
    'cart' => [
        'items' => [
            [
                'variant_id' => 1,
                'product_id' => 5,
                'quantity' => 2,
                'price' => 299.99,
                'product_name' => 'Premium Cotton Tee',
                'size' => 'M',
                'color' => 'Black',
                'image' => 'path/to/image.jpg'
            ],
            // ... more items
        ],
        'updated_at' => '2025-01-15 10:30:00'
    ]
]
```

### 2. Checkout Component

**CheckoutService**

Orchestrates the checkout process including customer creation, order creation, and payment processing.

```php
class CheckoutService
{
    public function __construct(
        private CustomerRepository $customerRepo,
        private OrderService $orderService,
        private PaymentService $paymentService,
        private StockService $stockService,
        private CartService $cartService
    ) {}

    public function processCheckout(CheckoutDTO $data): Order
    {
        // 1. Validate stock availability
        // 2. Find or create customer
        // 3. Calculate totals with shipping and discounts
        // 4. Create order with pending status
        // 5. Process payment based on method
        // 6. Update stock if payment successful or COD
        // 7. Clear cart
        // 8. Return order
    }

    private function findOrCreateCustomer(CheckoutDTO $data): Customer
    private function calculateOrderTotal(Collection $items, ?string $discountCode): array
}
```

**CheckoutDTO**:
```php
class CheckoutDTO
{
    public function __construct(
        public string $fullName,
        public string $phone,
        public string $address,
        public string $city,
        public ?string $notes,
        public string $paymentMethod,
        public ?string $discountCode
    ) {}
}
```

### 3. Payment Processing Component

**PaymentService**

Handles payment gateway integration and payment record management.

```php
class PaymentService
{
    public function processCOD(Order $order): Payment
    public function processOnlinePayment(Order $order): PaymentResponseDTO
    public function handlePaymobCallback(array $data): void
    public function verifyPaymobTransaction(string $transactionId): bool
    private function generatePaymobPaymentKey(Order $order): string
}
```

**Paymob Integration Flow**:
1. Authenticate with Paymob API (get auth token)
2. Register order with Paymob (get order ID)
3. Generate payment key with order details
4. Redirect customer to Paymob iframe/hosted page
5. Handle callback from Paymob (success/failure)
6. Verify transaction via Paymob API
7. Update order and payment status

**PaymentResponseDTO**:
```php
class PaymentResponseDTO
{
    public function __construct(
        public bool $success,
        public string $redirectUrl,
        public ?string $transactionId,
        public ?string $errorMessage
    ) {}
}
```

### 4. Product Management Component

**ProductService**

Handles product CRUD operations, slug generation, and featured product management.

```php
class ProductService
{
    public function create(array $data): Product
    public function update(Product $product, array $data): Product
    public function delete(Product $product): bool
    public function addImages(Product $product, array $images): void
    public function removeImage(ProductImage $image): bool
    public function reorderImages(Product $product, array $order): void
    public function addVariant(Product $product, array $data): ProductVariant
    public function updateVariant(ProductVariant $variant, array $data): ProductVariant
    public function deleteVariant(ProductVariant $variant): bool
    private function generateUniqueSlug(string $name): string
}
```

**ProductRepository**

Provides optimized queries for product retrieval.

```php
class ProductRepository
{
    public function findBySlug(string $slug): ?Product
    public function getFeatured(int $limit = 8): Collection
    public function getNewArrivals(int $limit = 8): Collection
    public function getFiltered(array $filters, int $perPage = 12): LengthAwarePaginator
    public function getRelated(Product $product, int $limit = 4): Collection
    public function getBestSellers(int $limit = 10): Collection
}
```

### 5. Stock Management Component

**StockService**

Manages inventory levels and stock validation.

```php
class StockService
{
    public function checkAvailability(int $variantId, int $quantity): bool
    public function reserve(int $variantId, int $quantity): void
    public function release(int $variantId, int $quantity): void
    public function decrementStock(int $variantId, int $quantity): void
    public function incrementStock(int $variantId, int $quantity): void
    public function getLowStockVariants(int $threshold = 5): Collection
    public function validateCartStock(Collection $cartItems): array
}
```

**Stock Update Rules**:
- COD orders: Decrement stock immediately on order creation
- Online payment: Decrement stock only after successful payment
- Order cancellation: Increment stock for all order items
- Concurrent access: Use database transactions with row locking

### 6. Order Management Component

**OrderService**

Handles order lifecycle management.

```php
class OrderService
{
    public function create(Customer $customer, Collection $items, array $totals): Order
    public function updateStatus(Order $order, string $status): Order
    public function cancel(Order $order): Order
    public function getCustomerOrders(Customer $customer): Collection
    public function trackOrder(string $orderNumber, string $phone): ?Order
    private function createOrderItems(Order $order, Collection $cartItems): void
    private function calculateEstimatedDelivery(string $city): Carbon
}
```

**Order Status Transitions**:
```
pending → confirmed → preparing → shipped → delivered
   ↓
cancelled (from any status except delivered)
```

### 7. Admin Dashboard Component

**DashboardController**

Provides analytics and overview data.

```php
class DashboardController
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'totalRevenue' => $this->calculateRevenue(),
            'totalOrders' => Order::count(),
            'totalCustomers' => Customer::count(),
            'bestSellers' => $this->getBestSellers(),
            'recentOrders' => $this->getRecentOrders(),
            'lowStockAlerts' => $this->getLowStockAlerts(),
            'revenueChart' => $this->getRevenueChartData()
        ]);
    }
}
```

### 8. Shipping Component

**ShippingService**

Calculates shipping fees and delivery estimates.

```php
class ShippingService
{
    private const FLAT_RATE = 50.00;
    private const FREE_SHIPPING_THRESHOLD = 1000.00;
    
    public function calculateShippingFee(float $subtotal): float
    {
        return $subtotal >= self::FREE_SHIPPING_THRESHOLD ? 0.00 : self::FLAT_RATE;
    }
    
    public function estimateDeliveryDate(string $city): Carbon
    {
        $daysToAdd = $city === 'Cairo' ? rand(3, 5) : rand(5, 7);
        return now()->addBusinessDays($daysToAdd);
    }
}
```

---

## Data Models

### Database Schema

The system uses the MySQL database schema defined in the original specification with the following Eloquent models:

#### Admin Model
```php
class Admin extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password'];
    protected $casts = ['created_at' => 'datetime'];
}
```

#### Category Model
```php
class Category extends Model
{
    protected $fillable = ['name'];
    
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
```

#### Product Model
```php
class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'description',
        'material', 'price', 'is_featured'
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
    
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }
    
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
    
    public function primaryImage(): ?string
    {
        return $this->images()->first()?->image_url ?? '/images/placeholder.jpg';
    }
    
    public function availableSizes(): Collection
    {
        return $this->variants()
            ->where('stock', '>', 0)
            ->pluck('size')
            ->unique();
    }
    
    public function availableColors(): Collection
    {
        return $this->variants()
            ->where('stock', '>', 0)
            ->pluck('color')
            ->unique();
    }
}
```

#### ProductImage Model
```php
class ProductImage extends Model
{
    public $timestamps = false;
    protected $fillable = ['product_id', 'image_url'];
    
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
```

#### ProductVariant Model
```php
class ProductVariant extends Model
{
    public $timestamps = false;
    protected $fillable = ['product_id', 'size', 'color', 'stock'];
    
    protected $casts = [
        'stock' => 'integer'
    ];
    
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    
    public function isInStock(): bool
    {
        return $this->stock > 0;
    }
    
    public function hasStock(int $quantity): bool
    {
        return $this->stock >= $quantity;
    }
}
```

#### Customer Model
```php
class Customer extends Model
{
    protected $fillable = ['full_name', 'phone', 'city', 'address'];
    
    protected $casts = ['created_at' => 'datetime'];
    
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
    
    public function totalSpent(): float
    {
        return $this->orders()
            ->where('payment_status', 'paid')
            ->sum('total_price');
    }
}
```

#### Order Model
```php
class Order extends Model
{
    protected $fillable = [
        'customer_id', 'total_price', 'payment_method',
        'payment_status', 'order_status', 'notes',
        'shipping_fee', 'discount_amount', 'subtotal'
    ];
    
    protected $casts = [
        'total_price' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'created_at' => 'datetime'
    ];
    
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
    
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
    
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
    
    public function getOrderNumberAttribute(): string
    {
        return 'ORD-' . str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }
}
```

#### OrderItem Model
```php
class OrderItem extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'order_id', 'product_id', 'variant_id',
        'quantity', 'price'
    ];
    
    protected $casts = [
        'quantity' => 'integer',
        'price' => 'decimal:2'
    ];
    
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
    
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
    
    public function getSubtotalAttribute(): float
    {
        return $this->quantity * $this->price;
    }
}
```

#### Payment Model
```php
class Payment extends Model
{
    protected $fillable = [
        'order_id', 'method', 'transaction_id',
        'payment_proof', 'status'
    ];
    
    protected $casts = ['created_at' => 'datetime'];
    
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
```

#### Coupon Model (Optional)
```php
class Coupon extends Model
{
    protected $fillable = [
        'code', 'discount_percent', 'expires_at', 'is_active'
    ];
    
    protected $casts = [
        'discount_percent' => 'integer',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'created_at' => 'datetime'
    ];
    
    public function isValid(): bool
    {
        return $this->is_active 
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
    
    public function calculateDiscount(float $subtotal): float
    {
        return $subtotal * ($this->discount_percent / 100);
    }
}
```

#### Setting Model
```php
class Setting extends Model
{
    protected $fillable = ['key', 'value'];
    
    public static function get(string $key, $default = null)
    {
        return cache()->remember("setting.{$key}", 3600, function () use ($key, $default) {
            return self::where('key', $key)->value('value') ?? $default;
        });
    }
    
    public static function set(string $key, $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
        cache()->forget("setting.{$key}");
    }
}
```

### Database Indexes

For optimal query performance, the following indexes should be created:

```sql
-- Products table
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_featured ON products(is_featured);
CREATE INDEX idx_products_slug ON products(slug);

-- Product variants table
CREATE INDEX idx_variants_product ON product_variants(product_id);
CREATE INDEX idx_variants_stock ON product_variants(stock);
CREATE UNIQUE INDEX idx_variants_unique ON product_variants(product_id, size, color);

-- Orders table
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_status ON orders(order_status);
CREATE INDEX idx_orders_payment_status ON orders(payment_status);
CREATE INDEX idx_orders_created ON orders(created_at);

-- Customers table
CREATE UNIQUE INDEX idx_customers_phone ON customers(phone);

-- Payments table
CREATE INDEX idx_payments_order ON payments(order_id);
CREATE INDEX idx_payments_transaction ON payments(transaction_id);
```

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system—essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

Before defining properties, let me analyze the acceptance criteria for testability using the prework tool.


### Property 1: Slug Generation Produces URL-Friendly Format

*For any* product name string, the generated slug SHALL contain only lowercase letters, numbers, and hyphens, with no spaces or special characters.

**Validates: Requirements 1.7**

### Property 2: Slug Uniqueness with Numeric Suffixes

*For any* set of products with duplicate names, each generated slug SHALL be unique, with subsequent duplicates receiving incrementing numeric suffixes (e.g., "premium-tee", "premium-tee-2", "premium-tee-3").

**Validates: Requirements 1.8**

### Property 3: Variant Uniqueness Constraint

*For any* product, attempting to create a variant with a size and color combination that already exists for that product SHALL be rejected, maintaining the uniqueness constraint.

**Validates: Requirements 3.5**

### Property 4: Variant Deletion Preserves Order History

*For any* product variant that exists in one or more orders, deleting the variant SHALL preserve all order item data referencing that variant, ensuring order history integrity.

**Validates: Requirements 3.8**

### Property 5: Category Deletion Nullifies Product References

*For any* category containing products, deleting the category SHALL set the category_id to null for all associated products without deleting the products themselves.

**Validates: Requirements 4.4**

### Property 6: Size Filter Returns Only Matching In-Stock Products

*For any* size filter value, the filtered product list SHALL contain only products that have at least one variant with that exact size and positive stock quantity.

**Validates: Requirements 6.3**

### Property 7: Color Filter Returns Only Matching In-Stock Products

*For any* color filter value, the filtered product list SHALL contain only products that have at least one variant with that exact color and positive stock quantity.

**Validates: Requirements 6.4**

### Property 8: Price Range Filter Bounds

*For any* price range with minimum and maximum values, all returned products SHALL have prices greater than or equal to the minimum and less than or equal to the maximum.

**Validates: Requirements 6.5**

### Property 9: Variant Selection Displays Correct Stock

*For any* size and color selection combination, the displayed stock availability SHALL exactly match the stock value of the corresponding product variant in the database.

**Validates: Requirements 7.6**

### Property 10: Cart Quantity Increment for Duplicate Additions

*For any* variant already present in the cart, adding the same variant again SHALL increment the existing item's quantity by 1 rather than creating a duplicate cart entry.

**Validates: Requirements 8.2**

### Property 11: Cart Quantity Capped at Available Stock

*For any* cart item quantity update that exceeds the variant's available stock, the system SHALL limit the quantity to the maximum available stock and prevent exceeding inventory levels.

**Validates: Requirements 8.8**

### Property 12: Egyptian Phone Number Validation

*For any* phone number input, the validation SHALL accept strings matching the pattern of 11 digits starting with "01" and reject all other formats.

**Validates: Requirements 9.3**

### Property 13: Customer Record Reuse by Phone Number

*For any* checkout submission with a phone number that already exists in the customers table, the system SHALL reuse the existing customer record rather than creating a duplicate.

**Validates: Requirements 9.9**

### Property 14: COD Order Immediate Stock Decrement

*For any* order created with payment method "cod", the system SHALL immediately decrement the stock quantities for all ordered variants by their respective order quantities.

**Validates: Requirements 10.4**

### Property 15: Successful Payment Stock Decrement

*For any* order with a successful online payment (payment_status changes to "paid"), the system SHALL decrement stock quantities for all ordered variants by their respective order quantities.

**Validates: Requirements 11.7**

### Property 16: Flat Shipping Fee Application

*For any* order with subtotal less than the free shipping threshold, the shipping fee SHALL be exactly 50.00 EGP.

**Validates: Requirements 13.1**

### Property 17: Free Shipping Threshold

*For any* order with subtotal greater than or equal to 1000.00 EGP, the shipping fee SHALL be 0.00 EGP.

**Validates: Requirements 13.4**

### Property 18: Discount Percentage Calculation

*For any* valid discount code with a percentage value and any order subtotal, the discount amount SHALL equal the subtotal multiplied by the discount percentage divided by 100.

**Validates: Requirements 16.6**

### Property 19: Bcrypt Password Hashing

*For any* admin password string, the hashed password SHALL be verifiable using bcrypt and SHALL use a cost factor of 12.

**Validates: Requirements 17.9**

### Property 20: Paid Order Stock Decrement

*For any* order with payment_status "paid", the stock quantities for all ordered variants SHALL be decremented by their respective order quantities.

**Validates: Requirements 20.1**

### Property 21: Order Cancellation Stock Restoration

*For any* order that is cancelled, the stock quantities for all ordered variants SHALL be incremented by their respective order quantities, restoring inventory levels.

**Validates: Requirements 20.3**

### Property 22: Insufficient Stock Checkout Rejection

*For any* checkout attempt where the requested quantity for any variant exceeds its available stock, the checkout SHALL be rejected with an appropriate error message.

**Validates: Requirements 20.5**

### Property 23: XSS Input Sanitization

*For any* text input containing HTML tags or JavaScript code, the sanitization process SHALL remove or escape the dangerous content, preventing XSS attacks.

**Validates: Requirements 23.2**

### Property 24: SEO-Friendly URL Generation

*For any* product, the generated URL SHALL use the product's slug and follow SEO-friendly patterns (lowercase, hyphens, no special characters).

**Validates: Requirements 25.7**

---

## Error Handling

### Error Categories

**Validation Errors**:
- Form validation failures (400 Bad Request)
- Return JSON with field-specific error messages
- Display errors next to form fields in Blade views

**Business Logic Errors**:
- Insufficient stock (422 Unprocessable Entity)
- Invalid discount code (422 Unprocessable Entity)
- Duplicate variant creation (409 Conflict)
- Custom exception classes with descriptive messages

**Payment Errors**:
- Payment gateway failures (502 Bad Gateway)
- Transaction verification failures (422 Unprocessable Entity)
- Log full error details for debugging
- Display user-friendly messages to customers

**Authentication Errors**:
- Invalid credentials (401 Unauthorized)
- Session expiration (401 Unauthorized)
- Redirect to login page with return URL

**System Errors**:
- Database connection failures (500 Internal Server Error)
- File upload failures (500 Internal Server Error)
- Log to Laravel log files with stack traces
- Display generic error page to users

### Exception Handling Strategy

```php
// Custom Exceptions
class InsufficientStockException extends Exception
{
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly int $requested,
        public readonly int $available
    ) {
        parent::__construct(
            "Insufficient stock for variant {$variant->id}. Requested: {$requested}, Available: {$available}"
        );
    }
}

class InvalidDiscountCodeException extends Exception
{
    public function __construct(string $code)
    {
        parent::__construct("Invalid or expired discount code: {$code}");
    }
}

class PaymentFailedException extends Exception
{
    public function __construct(
        public readonly string $gateway,
        public readonly ?string $transactionId,
        string $message
    ) {
        parent::__construct("Payment failed via {$gateway}: {$message}");
    }
}
```

### Error Logging

All errors should be logged with appropriate context:

```php
Log::error('Payment processing failed', [
    'order_id' => $order->id,
    'payment_method' => $order->payment_method,
    'amount' => $order->total_price,
    'error' => $exception->getMessage(),
    'trace' => $exception->getTraceAsString()
]);
```

### User-Facing Error Messages

**Validation Errors**:
- "Please enter a valid phone number (11 digits starting with 01)"
- "Product name must be between 3 and 255 characters"
- "Please select a city from the list"

**Stock Errors**:
- "Sorry, only {available} items available for {product_name} ({size}, {color})"
- "This item is currently out of stock"

**Payment Errors**:
- "Payment processing failed. Please try again or use a different payment method"
- "Your payment was declined. Please check your payment details"

**System Errors**:
- "Something went wrong. Please try again later"
- "We're experiencing technical difficulties. Our team has been notified"

---

## Testing Strategy

### Testing Approach

The testing strategy employs a dual approach combining property-based testing for universal behaviors and example-based unit testing for specific scenarios.

### Property-Based Testing

**Framework**: [PestPHP](https://pestphp.com/) with [pest-plugin-faker](https://github.com/pestphp/pest-plugin-faker) for property-based testing in Laravel.

**Configuration**:
- Minimum 100 iterations per property test
- Each property test references its design document property
- Tag format: `Feature: premium-tshirt-ecommerce, Property {number}: {property_text}`

**Property Test Examples**:

```php
// Property 1: Slug Generation
it('generates URL-friendly slugs for any product name', function () {
    // Feature: premium-tshirt-ecommerce, Property 1: Slug Generation Produces URL-Friendly Format
    
    $productService = app(ProductService::class);
    
    for ($i = 0; $i < 100; $i++) {
        $name = fake()->words(rand(1, 5), true);
        $slug = $productService->generateSlug($name);
        
        expect($slug)
            ->toMatch('/^[a-z0-9-]+$/')
            ->not->toContain(' ')
            ->not->toContain('_');
    }
})->group('property-based', 'slug-generation');

// Property 8: Price Range Filter
it('returns only products within specified price range', function () {
    // Feature: premium-tshirt-ecommerce, Property 8: Price Range Filter Bounds
    
    for ($i = 0; $i < 100; $i++) {
        $minPrice = fake()->randomFloat(2, 0, 500);
        $maxPrice = fake()->randomFloat(2, $minPrice, 1000);
        
        // Create random products
        Product::factory()->count(20)->create([
            'price' => fake()->randomFloat(2, 0, 1000)
        ]);
        
        $filtered = app(ProductRepository::class)->getFiltered([
            'min_price' => $minPrice,
            'max_price' => $maxPrice
        ]);
        
        foreach ($filtered as $product) {
            expect($product->price)
                ->toBeGreaterThanOrEqual($minPrice)
                ->toBeLessThanOrEqual($maxPrice);
        }
        
        Product::truncate();
    }
})->group('property-based', 'filtering');

// Property 14: COD Stock Decrement
it('immediately decrements stock for COD orders', function () {
    // Feature: premium-tshirt-ecommerce, Property 14: COD Order Immediate Stock Decrement
    
    for ($i = 0; $i < 100; $i++) {
        $variant = ProductVariant::factory()->create([
            'stock' => fake()->numberBetween(10, 100)
        ]);
        $initialStock = $variant->stock;
        $orderQuantity = fake()->numberBetween(1, 5);
        
        $order = Order::factory()->create([
            'payment_method' => 'cod',
            'payment_status' => 'pending'
        ]);
        
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'variant_id' => $variant->id,
            'quantity' => $orderQuantity
        ]);
        
        app(StockService::class)->processOrderStock($order);
        
        $variant->refresh();
        expect($variant->stock)->toBe($initialStock - $orderQuantity);
        
        // Cleanup
        $order->delete();
        $variant->delete();
    }
})->group('property-based', 'stock-management');

// Property 21: Order Cancellation Stock Restoration
it('restores stock when orders are cancelled', function () {
    // Feature: premium-tshirt-ecommerce, Property 21: Order Cancellation Stock Restoration
    
    for ($i = 0; $i < 100; $i++) {
        $variant = ProductVariant::factory()->create([
            'stock' => fake()->numberBetween(5, 50)
        ]);
        $initialStock = $variant->stock;
        $orderQuantity = fake()->numberBetween(1, 5);
        
        $order = Order::factory()->create([
            'order_status' => 'confirmed',
            'payment_status' => 'paid'
        ]);
        
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'variant_id' => $variant->id,
            'quantity' => $orderQuantity
        ]);
        
        // Decrement stock
        $variant->decrement('stock', $orderQuantity);
        $stockAfterOrder = $variant->fresh()->stock;
        
        // Cancel order
        app(OrderService::class)->cancel($order);
        
        $variant->refresh();
        expect($variant->stock)->toBe($stockAfterOrder + $orderQuantity);
        
        // Cleanup
        $order->delete();
        $variant->delete();
    }
})->group('property-based', 'order-management');
```

### Unit Testing

**Framework**: PestPHP

**Coverage Areas**:
- Service layer methods
- Repository query methods
- Model relationships and accessors
- Validation rules
- Helper functions

**Unit Test Examples**:

```php
// Cart Service Tests
describe('CartService', function () {
    it('adds new item to empty cart', function () {
        $cart = app(CartService::class);
        $variant = ProductVariant::factory()->create();
        
        $cart->add($variant->id, 2);
        
        expect($cart->getItemCount())->toBe(1);
        expect($cart->getItems()->first()['quantity'])->toBe(2);
    });
    
    it('increments quantity for existing item', function () {
        $cart = app(CartService::class);
        $variant = ProductVariant::factory()->create();
        
        $cart->add($variant->id, 1);
        $cart->add($variant->id, 1);
        
        expect($cart->getItemCount())->toBe(1);
        expect($cart->getItems()->first()['quantity'])->toBe(2);
    });
    
    it('calculates correct total', function () {
        $cart = app(CartService::class);
        $variant1 = ProductVariant::factory()->create();
        $variant2 = ProductVariant::factory()->create();
        
        $cart->add($variant1->id, 2);
        $cart->add($variant2->id, 1);
        
        $expectedTotal = ($variant1->product->price * 2) + $variant2->product->price;
        expect($cart->getTotal())->toBe($expectedTotal);
    });
});

// Shipping Service Tests
describe('ShippingService', function () {
    it('applies flat rate for orders below threshold', function () {
        $shipping = app(ShippingService::class);
        
        expect($shipping->calculateShippingFee(500.00))->toBe(50.00);
        expect($shipping->calculateShippingFee(999.99))->toBe(50.00);
    });
    
    it('applies free shipping for orders at or above threshold', function () {
        $shipping = app(ShippingService::class);
        
        expect($shipping->calculateShippingFee(1000.00))->toBe(0.00);
        expect($shipping->calculateShippingFee(1500.00))->toBe(0.00);
    });
});

// Discount Calculation Tests
describe('Coupon', function () {
    it('calculates correct discount amount', function () {
        $coupon = Coupon::factory()->create(['discount_percent' => 20]);
        
        expect($coupon->calculateDiscount(1000.00))->toBe(200.00);
        expect($coupon->calculateDiscount(500.00))->toBe(100.00);
    });
    
    it('identifies expired coupons', function () {
        $expired = Coupon::factory()->create([
            'expires_at' => now()->subDay(),
            'is_active' => true
        ]);
        
        expect($expired->isValid())->toBeFalse();
    });
});
```

### Integration Testing

**Coverage Areas**:
- Complete checkout flow (cart → checkout → payment → order creation)
- Payment gateway integration (mocked Paymob responses)
- Order status transitions
- Stock management across concurrent requests
- Admin authentication and authorization

**Integration Test Examples**:

```php
// Checkout Flow Integration Test
it('completes full COD checkout flow', function () {
    $variant = ProductVariant::factory()->create(['stock' => 10]);
    $cart = app(CartService::class);
    $cart->add($variant->id, 2);
    
    $checkoutData = new CheckoutDTO(
        fullName: 'John Doe',
        phone: '01234567890',
        address: '123 Test Street, Apartment 4',
        city: 'Cairo',
        notes: null,
        paymentMethod: 'cod',
        discountCode: null
    );
    
    $order = app(CheckoutService::class)->processCheckout($checkoutData);
    
    expect($order)->toBeInstanceOf(Order::class);
    expect($order->payment_method)->toBe('cod');
    expect($order->payment_status)->toBe('pending');
    expect($order->items)->toHaveCount(1);
    expect($cart->getItemCount())->toBe(0);
    
    $variant->refresh();
    expect($variant->stock)->toBe(8);
});

// Payment Gateway Integration Test (Mocked)
it('handles successful Paymob payment', function () {
    Http::fake([
        'accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'test_token']),
        'accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 12345]),
        'accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'payment_key'])
    ]);
    
    $order = Order::factory()->create([
        'payment_method' => 'online',
        'payment_status' => 'pending'
    ]);
    
    $response = app(PaymentService::class)->processOnlinePayment($order);
    
    expect($response->success)->toBeTrue();
    expect($response->redirectUrl)->toContain('paymob.com');
});
```

### Feature Testing

**Coverage Areas**:
- Full page rendering
- Form submissions
- Navigation flows
- Admin dashboard functionality

**Feature Test Examples**:

```php
// Product Listing Feature Test
it('displays products with filters', function () {
    Product::factory()->count(15)->create();
    
    $response = $this->get('/products');
    
    $response->assertStatus(200);
    $response->assertViewHas('products');
    $response->assertSee('Filters');
});

// Admin Product Management Feature Test
it('allows admin to create product', function () {
    $admin = Admin::factory()->create();
    $category = Category::factory()->create();
    
    $response = $this->actingAs($admin, 'admin')
        ->post('/admin/products', [
            'name' => 'Test Product',
            'description' => 'Test description',
            'price' => 299.99,
            'category_id' => $category->id,
            'material' => 'Cotton',
            'is_featured' => true
        ]);
    
    $response->assertRedirect();
    $this->assertDatabaseHas('products', [
        'name' => 'Test Product',
        'price' => 299.99
    ]);
});
```

### Performance Testing

**Tools**: Laravel Telescope, Laravel Debugbar

**Metrics**:
- Page load time < 3 seconds on 3G
- Database queries per page < 20
- Memory usage < 128MB per request
- Image optimization (WebP, lazy loading)

**Performance Test Checklist**:
- [ ] Homepage loads in < 3s with 8 featured products
- [ ] Product listing with 12 products loads in < 3s
- [ ] Product detail page with 5 images loads in < 3s
- [ ] Checkout process completes in < 5s
- [ ] Admin dashboard loads in < 2s
- [ ] N+1 query detection and resolution
- [ ] Cache hit rate > 80% for product queries

### Test Data Factories

Laravel factories for generating test data:

```php
// ProductFactory
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(),
            'description' => fake()->paragraph(),
            'material' => fake()->randomElement(['Cotton', 'Polyester', 'Blend']),
            'price' => fake()->randomFloat(2, 199, 999),
            'is_featured' => fake()->boolean(20)
        ];
    }
}

// ProductVariantFactory
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'size' => fake()->randomElement(['XS', 'S', 'M', 'L', 'XL', 'XXL']),
            'color' => fake()->colorName(),
            'stock' => fake()->numberBetween(0, 100)
        ];
    }
}

// OrderFactory
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'subtotal' => fake()->randomFloat(2, 200, 2000),
            'shipping_fee' => 50.00,
            'discount_amount' => 0.00,
            'total_price' => fake()->randomFloat(2, 250, 2050),
            'payment_method' => fake()->randomElement(['cod', 'online']),
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'notes' => fake()->optional()->sentence()
        ];
    }
}
```

### Continuous Integration

**CI Pipeline** (GitHub Actions / GitLab CI):
1. Install dependencies (`composer install`)
2. Run static analysis (`phpstan analyse`)
3. Run code style checks (`php-cs-fixer`)
4. Run unit tests (`php artisan test --testsuite=Unit`)
5. Run property-based tests (`php artisan test --group=property-based`)
6. Run integration tests (`php artisan test --testsuite=Feature`)
7. Generate coverage report (minimum 80% coverage)

---

## Implementation Notes

### Development Phases

**Phase 1: Foundation** (Week 1-2)
- Database migrations and seeders
- Eloquent models with relationships
- Repository layer implementation
- Basic admin authentication

**Phase 2: Product Management** (Week 2-3)
- Product CRUD operations
- Image upload and management
- Variant management
- Category management
- Admin dashboard UI

**Phase 3: Customer Experience** (Week 3-4)
- Homepage with featured products
- Product listing with filters
- Product detail page
- Shopping cart functionality
- Session management

**Phase 4: Checkout & Payment** (Week 4-5)
- Guest checkout form
- Shipping calculation
- Discount code system
- COD payment flow
- Paymob integration
- Order creation

**Phase 5: Order Management** (Week 5-6)
- Admin order dashboard
- Order status management
- Customer management
- Order tracking for customers
- Stock management automation

**Phase 6: Optimization & Polish** (Week 6-7)
- Performance optimization
- Image optimization (WebP conversion)
- Caching implementation
- SEO optimization
- Responsive design refinement
- Error handling improvements

**Phase 7: Testing & Deployment** (Week 7-8)
- Comprehensive testing (unit, integration, property-based)
- Security audit
- Performance testing
- Production deployment
- Monitoring setup

### Security Considerations

**Input Validation**:
- All form inputs validated using Laravel Form Requests
- Server-side validation for all user inputs
- Client-side validation for UX (not security)

**XSS Prevention**:
- Blade template engine auto-escapes output
- Use `{!! !!}` only for trusted admin content
- Sanitize rich text inputs

**SQL Injection Prevention**:
- Use Eloquent ORM and Query Builder (parameterized queries)
- Never concatenate user input into raw SQL

**CSRF Protection**:
- Laravel's built-in CSRF middleware enabled
- `@csrf` directive in all forms

**Authentication Security**:
- Bcrypt password hashing (cost factor 12)
- Session-based authentication
- Secure session configuration (httpOnly, secure in production)
- Rate limiting on login attempts

**File Upload Security**:
- Validate file types (MIME type checking)
- Limit file sizes (5MB max)
- Store uploads outside web root or use signed URLs
- Generate unique filenames to prevent overwrites

**Payment Security**:
- Never store credit card details
- Use Paymob's secure payment gateway
- Verify all payment callbacks
- Log all payment transactions

**Rate Limiting**:
- API rate limiting: 100 requests/minute per IP
- Login rate limiting: 5 attempts per minute
- Checkout rate limiting: 10 attempts per hour per session

### Performance Optimization Strategies

**Database Optimization**:
- Eager loading relationships to prevent N+1 queries
- Database indexes on frequently queried columns
- Query result caching for product listings
- Pagination for large datasets

**Caching Strategy**:
- Cache featured products (1 hour TTL)
- Cache category list (24 hours TTL)
- Cache settings (1 hour TTL)
- Cache product listings (15 minutes TTL)
- Invalidate cache on data updates

**Image Optimization**:
- Convert uploads to WebP format
- Generate multiple sizes (thumbnail, medium, large)
- Lazy loading for below-the-fold images
- CDN for static assets (optional)

**Frontend Optimization**:
- Minify CSS and JavaScript
- Combine asset files
- Browser caching headers (1 year for static assets)
- Gzip compression
- Defer non-critical JavaScript

**Session Optimization**:
- Use database or Redis for session storage (not file-based)
- Clean up expired sessions regularly
- Optimize session data size

### Deployment Checklist

**Pre-Deployment**:
- [ ] All tests passing (unit, integration, property-based)
- [ ] Code review completed
- [ ] Security audit completed
- [ ] Performance testing completed
- [ ] Database migrations tested
- [ ] Environment variables configured
- [ ] SSL certificate installed
- [ ] Backup strategy in place

**Deployment Steps**:
1. Clone repository to production server
2. Install dependencies (`composer install --no-dev --optimize-autoloader`)
3. Configure `.env` file with production settings
4. Generate application key (`php artisan key:generate`)
5. Run database migrations (`php artisan migrate --force`)
6. Seed initial data (`php artisan db:seed --class=AdminSeeder`)
7. Link storage (`php artisan storage:link`)
8. Optimize application (`php artisan optimize`)
9. Set proper file permissions
10. Configure web server (Nginx/Apache)
11. Set up queue worker (for async jobs)
12. Configure cron jobs (for scheduled tasks)
13. Set up monitoring and logging

**Post-Deployment**:
- [ ] Verify homepage loads correctly
- [ ] Test product browsing
- [ ] Test cart functionality
- [ ] Test checkout flow (COD and online payment)
- [ ] Test admin login and dashboard
- [ ] Verify payment gateway integration
- [ ] Check error logging
- [ ] Monitor performance metrics
- [ ] Set up uptime monitoring

### Monitoring and Maintenance

**Monitoring Tools**:
- Laravel Telescope (development)
- Application Performance Monitoring (APM) tool
- Server monitoring (CPU, memory, disk)
- Database monitoring (query performance)
- Error tracking (Sentry, Bugsnag)
- Uptime monitoring (Pingdom, UptimeRobot)

**Maintenance Tasks**:
- Daily: Review error logs
- Weekly: Database backup verification
- Weekly: Security updates check
- Monthly: Performance review
- Monthly: Disk space cleanup
- Quarterly: Security audit
- Quarterly: Dependency updates

---

## Conclusion

This design document provides a comprehensive technical specification for the premium t-shirt e-commerce platform. The architecture emphasizes:

- **Separation of concerns** through layered architecture (Controllers → Services → Repositories → Models)
- **Testability** with property-based testing for universal behaviors and unit tests for specific scenarios
- **Security** through input validation, XSS prevention, CSRF protection, and secure payment integration
- **Performance** through caching, query optimization, and image optimization
- **Maintainability** through clean code structure, comprehensive testing, and clear documentation

The implementation follows Laravel best practices and modern PHP development standards, ensuring a scalable, secure, and maintainable e-commerce platform that delivers a premium shopping experience.
