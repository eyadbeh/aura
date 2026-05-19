# AURA — Premium T-Shirt E-Commerce Platform
## Complete Project Manual, Strengths Analysis & Missing Features

---

## 📖 Table of Contents

1. [Project Overview](#project-overview)
2. [Architecture & Tech Stack](#architecture--tech-stack)
3. [Database Schema](#database-schema)
4. [User Manual — Customer Storefront](#user-manual--customer-storefront)
5. [User Manual — Admin Dashboard](#user-manual--admin-dashboard)
6. [Strengths](#-strengths)
7. [What's Missing & Recommendations](#-whats-missing--recommendations)

---

## Project Overview

**AURA** is a Laravel-based premium t-shirt e-commerce platform targeting the **Egyptian market**. It features:
- Guest checkout (no user registration required)
- Session-based cart
- Cash on Delivery (COD) + Paymob online payment integration
- Full admin dashboard for product/order/customer management
- Dark/light mode toggle
- Responsive design with Tailwind CSS 4 + Alpine.js

---

## Architecture & Tech Stack

| Layer | Technology |
|-------|-----------|
| **Framework** | Laravel 11.x (PHP 8.2+) |
| **Frontend** | Blade templates + Alpine.js + Tailwind CSS 4 |
| **Build Tool** | Vite 8 |
| **Database** | MySQL |
| **Session** | Database-driven |
| **Cache** | Database-driven |
| **Payments** | Paymob (Egyptian payment gateway) |
| **Fonts** | Inter (via Bunny Fonts) |

### Clean Architecture Layers

```mermaid
graph TD
    A[Blade Views] --> B[Controllers]
    B --> C[Services]
    C --> D[Repositories]
    D --> E[Eloquent Models]
    B --> F[Form Requests / DTOs]
    C --> G[DTOs]
```

| Layer | Files |
|-------|-------|
| **Models** (12) | Admin, Category, Product, ProductImage, ProductVariant, Customer, Order, OrderItem, Payment, Coupon, Setting, User |
| **Services** (7) | CartService, CheckoutService, OrderService, PaymentService, ProductService, ShippingService, StockService |
| **Repositories** (5) | ProductRepository, OrderRepository, CustomerRepository, CategoryRepository, VariantRepository |
| **Controllers** (14) | 6 customer-facing + 8 admin controllers |
| **Form Requests** (10) | 2 customer + 8 admin validation classes |
| **DTOs** (2) | CheckoutDTO, PaymentResponseDTO |

---

## Database Schema

```mermaid
erDiagram
    admins {
        int id PK
        string name
        string email UK
        string password
        timestamp created_at
    }
    categories {
        int id PK
        string name UK
    }
    products {
        int id PK
        int category_id FK
        string name
        string slug UK
        text description
        string material
        decimal price
        boolean is_featured
        timestamps
    }
    product_images {
        int id PK
        int product_id FK
        string image_url
    }
    product_variants {
        int id PK
        int product_id FK
        string size
        string color
        int stock
    }
    customers {
        int id PK
        string full_name
        string phone UK
        string city
        text address
        timestamp created_at
    }
    orders {
        int id PK
        int customer_id FK
        decimal subtotal
        decimal shipping_fee
        decimal discount_amount
        decimal total_price
        enum payment_method
        enum payment_status
        enum order_status
        text notes
        timestamp created_at
    }
    order_items {
        int id PK
        int order_id FK
        int product_id FK
        int variant_id FK
        int quantity
        decimal price
    }
    payments {
        int id PK
        int order_id FK
        enum method
        enum status
        string transaction_id
        text payment_proof
        timestamps
    }
    coupons {
        int id PK
        string code UK
        int discount_percent
        timestamp expires_at
        boolean is_active
        timestamp created_at
    }
    settings {
        int id PK
        string key UK
        text value
    }

    categories ||--o{ products : "has"
    products ||--o{ product_images : "has"
    products ||--o{ product_variants : "has"
    customers ||--o{ orders : "places"
    orders ||--o{ order_items : "contains"
    orders ||--|| payments : "has"
    products ||--o{ order_items : "in"
    product_variants ||--o{ order_items : "in"
```

---

## User Manual — Customer Storefront

### 🏠 Homepage (`/`)
- **Hero Section** — Brand messaging with "Shop Now" and "Track Order" CTAs
- **Featured Products** — Up to 8 products marked as `is_featured = true`
- **New Arrivals** — 8 most recently added products
- **Dark/Light mode toggle** — persisted in localStorage

### 🛍️ Product Listing (`/products`)
- **Grid display** — 12 products per page with pagination
- **Filters available:**
  - Size (XS, S, M, L, XL, XXL)
  - Color (dynamically loaded from in-stock variants)
  - Price range (min/max)
  - Category
- Clear filters button and result count

### 📦 Product Detail (`/products/{slug}`)
- Product images gallery
- Size & color selection dropdowns
- Stock availability display per selected variant
- Add to cart (AJAX)
- Related products section (4 products from same category)

### 🛒 Shopping Cart (`/cart`)
- View all cart items with thumbnail, name, size, color, price
- Quantity increment/decrement controls
- Subtotal & total display
- "Continue Shopping" and "Proceed to Checkout" buttons
- AJAX-powered — no page reloads for quantity changes

### 💳 Checkout (`/checkout`)
| Field | Validation |
|-------|-----------|
| Full Name | Required, 2-100 chars |
| Phone | Required, 11 digits starting with `01` (Egyptian format) |
| Address | Required, 5-500 chars |
| City | Required, must be from predefined list of 30 Egyptian cities |
| Notes | Optional, max 500 chars |
| Payment Method | `cod` or `online` |
| Discount Code | Optional, validated against `coupons` table |

**Checkout flow:**
1. Stock validated for all cart items
2. Customer found-or-created by phone number
3. Order totals calculated (subtotal + shipping - discount)
4. Order created with `pending` status
5. Payment processed:
   - **COD** → Payment record created, stock decremented, redirect to confirmation
   - **Online** → Paymob payment key generated, user redirected to Paymob iframe
6. Cart cleared

**Shipping:**
- Flat rate: **50 EGP**
- Free shipping on orders **≥ 1,000 EGP**
- Estimated delivery: Cairo 3–5 days, other cities 5–7 days

### 📋 Order Tracking (`/track-order`)
- Enter order number (e.g., `ORD-000001`) and phone number
- View order timeline with statuses: `pending → confirmed → preparing → shipped → delivered`
- View estimated delivery date

### ✅ Order Confirmation (`/checkout/success/{order}`)
- Displays order number, items, total, estimated delivery
- Session-gated — only accessible immediately after checkout

---

## User Manual — Admin Dashboard

### 🔐 Admin Login (`/admin/login`)
- Email + password authentication
- Separate `admin` auth guard
- 24-hour session lifetime
- Rate limited: 5 attempts per minute
- Default admin seeded via `AdminSeeder`

### 📊 Dashboard (`/admin`)
- **Key Metrics:** Total revenue, order count, customer count, average order value
- **Best Sellers:** Top 5 products by total quantity sold
- **Recent Orders:** Last 10 orders
- **Low Stock Alerts:** Variants with stock ≤ 5
- **Revenue Chart:** Date-range filterable chart data

### 👕 Product Management (`/admin/products`)
| Action | Route |
|--------|-------|
| List all products | `GET /admin/products` |
| Create product | `GET /admin/products/create` → `POST /admin/products` |
| Edit product | `GET /admin/products/{id}/edit` → `PUT /admin/products/{id}` |
| Delete product | `DELETE /admin/products/{id}` |
| Upload images | `POST /admin/products/{id}/images` |
| Remove image | `DELETE /admin/products/images/{id}` |
| Reorder images | `POST /admin/products/{id}/images/reorder` |
| Add variant | `POST /admin/products/{id}/variants` |
| Update variant | `PATCH /admin/products/variants/{id}` |
| Delete variant | `DELETE /admin/products/variants/{id}` |

- Images: JPEG, PNG, WebP accepted, max 5MB each
- Slug auto-generated from product name (with numeric suffix for uniqueness)
- Variant uniqueness enforced (product + size + color combination)

### 📦 Order Management (`/admin/orders`)
- **List view** with filters: order status, payment status, search
- **Detail view** with customer info, order items, payment details
- **Status updates:**
  - Valid transitions: `pending → confirmed → preparing → shipped → delivered`
  - Cancel from any status except `delivered`
  - Cancellation restores stock for all order items
  - Delivered orders cannot be changed

### 📂 Category Management (`/admin/categories`)
- Create, edit, delete categories (inline)
- Unique name constraint
- Deletion nullifies `category_id` on associated products

### 👥 Customer Management (`/admin/customers`)
- List all customers with search
- View customer detail with order history and total spent

### 🎫 Coupon Management (`/admin/coupons`)
- Create discount codes with percentage and expiration date
- Activate/deactivate toggle
- Delete coupons

### ⚙️ Settings (`/admin/settings`)
- Key-value store with 1-hour cache
- Manage: contact info, social media links, payment options, shipping configuration

---

## 💪 Strengths

### 1. **Clean Architecture & Separation of Concerns**
The project follows a proper layered architecture with **Controllers → Services → Repositories → Models**. This is significantly better than the typical "fat controller" anti-pattern. Each service has a single responsibility:
- `CartService` handles session-based cart
- `StockService` handles concurrent-safe inventory
- `CheckoutService` orchestrates the entire checkout flow
- `PaymentService` handles Paymob integration

### 2. **Robust Stock Management**
- Uses `DB::transaction()` with `lockForUpdate()` for **row-level locking** to prevent race conditions
- Separate `reserve`, `release`, `decrementStock`, `incrementStock` methods
- Cart stock validation before checkout
- Stock restoration on order cancellation

### 3. **Comprehensive Payment Integration**
- Full Paymob integration with 3-step flow: authenticate → register order → generate payment key
- HMAC signature verification for callback security
- Handles both COD and online payments with proper status tracking
- Transaction verification capability
- Idempotent callback handling (won't double-process successful payments)

### 4. **Strong Validation Layer**
- 10 dedicated Form Request classes
- Egyptian phone format validation (`01xxxxxxxxx`)
- Proper validation for product fields, variants, categories, coupons, settings
- CheckoutRequest with comprehensive customer data validation

### 5. **Well-Designed Database Schema**
- 14 migrations covering all entities
- Proper foreign keys and indexes
- Unique constraints on slugs, phone numbers, variant combinations
- Clean separation between customers, orders, payments

### 6. **Extensive Test Suite**
- **28+ unit test files** covering:
  - All models (Product, Order, Customer, Admin, etc.)
  - All services (Cart, Stock, Checkout, Payment, Shipping, Product, Order)
  - All repositories
  - Form request validation
  - Integration tests

### 7. **Security Measures**
- CSRF protection on all forms
- Rate limiting on sensitive endpoints (login: 5/min, checkout: 10/hour, cart: 100/min)
- Admin auth with separate guard
- bcrypt password hashing (cost factor 12)
- Parameterized queries via Eloquent ORM
- Generic error messages on login failure

### 8. **Good UX Features**
- Dark/light mode with localStorage persistence
- AJAX cart operations (no page reloads)
- Toast notifications for user feedback
- Session-based cart persists across pages
- Guest checkout (no registration required)
- Order tracking by order number + phone

### 9. **Proper DTO Usage**
- `CheckoutDTO` and `PaymentResponseDTO` provide type-safe data transfer between layers
- Clean separation from request/response objects

### 10. **Settings System with Cache**
- Key-value store with 1-hour cache TTL
- Automatic cache invalidation on update
- Clean `get`/`set` API on the Setting model

---

## 🚨 What's Missing & Recommendations

### 🔴 Critical — Must Have

| # | Feature | Impact | Details |
|---|---------|--------|---------|
| 1 | **Email Notifications** | High | No order confirmation emails, no shipping notifications, no password reset. Customers have NO way to receive their order details except the one-time confirmation page. |
| 2 | **Wishlist / Save for Later** | Medium | No way for returning customers to bookmark products. |
| 3 | **Product Search** | High | **No search bar on the storefront.** Customers can only browse by category/filters. A text search (name + description) is essential for any e-commerce site. |
| 4 | **Image Optimization (WebP conversion)** | Medium | The spec requires WebP conversion with quality 85 + responsive image sizes (thumbnail, medium, large). The `ProductService` stores images as-is without conversion or resizing. |
| 5 | **XML Sitemap** | Medium | Spec requires XML sitemap for SEO. `robots.txt` exists but is bare. No sitemap controller or route. |
| 6 | **JSON-LD Structured Data** | Medium | Spec requires product structured data for Google rich results. Not implemented in any views. |

### 🟡 Important — Should Have

| # | Feature | Impact | Details |
|---|---------|--------|---------|
| 7 | **No "Forgot Password" for Admin** | Medium | Admin can't recover their password if lost. |
| 8 | **No Soft Deletes on Products** | Medium | Deleted products break order history display. `OrderItem` has `product_id` FK — if a product is deleted, order item references become null. Should use soft deletes. |
| 9 | **No Pagination on Admin Dashboard** | Low | Best sellers, recent orders are hardcoded limits. No next/prev on customer list details. |
| 10 | **ShippingService has hardcoded values** | Medium | Flat rate (50 EGP) and threshold (1,000 EGP) are constants instead of reading from Settings table. The admin can change shipping config in settings, but the service ignores it. |
| 11 | **No Admin Role/Permission System** | Medium | Only single-level admin. No concept of roles (super admin, order manager, product editor). |
| 12 | **No Export Functionality** | Medium | Admin can't export orders, customers, or products to CSV/Excel. Essential for business reporting. |
| 13 | **No Invoice/Receipt Generation** | Medium | No downloadable PDF invoice for orders. |
| 14 | **No Webhook Retry / Queue for Payments** | Medium | Paymob callback handling is synchronous. If the callback fails, there's no retry mechanism. Should use Laravel queues. |

### 🟢 Nice to Have — Enhancements

| # | Feature | Details |
|---|---------|---------|
| 15 | **No Product Reviews / Ratings** | Missing social proof mechanism. Reviews drive conversions. |
| 16 | **No Related Products Intelligence** | Current logic just picks from the same category. Could use order history to suggest "frequently bought together." |
| 17 | **No Customer Account Portal** | Customers can only track orders. They can't view past orders, manage addresses, or see their profile. |
| 18 | **No WhatsApp Integration** | Very common in Egyptian e-commerce. A "WhatsApp us" floating button and order notifications via WhatsApp API. |
| 19 | **No Analytics/Tracking Integration** | No Google Analytics, Facebook Pixel, or TikTok Pixel. Essential for marketing attribution. |
| 20 | **No Responsive Image `srcset`** | Images are served at full size on all devices. Should use `srcset` and `sizes` for performance. |
| 21 | **No Loading Skeleton/Spinners** | AJAX operations don't show loading states. Users might double-click buttons. |
| 22 | **No "Back in Stock" Notifications** | When a variant is out of stock, customers can't subscribe to be notified. |
| 23 | **No Multi-Language Support (Arabic)** | Egyptian market needs Arabic language support. All UI is English-only. |
| 24 | **No Currency Formatting Helper** | Prices are displayed as raw numbers. Should use a consistent `formatPrice()` helper showing "EGP 349.00" or "٣٤٩ ج.م". |
| 25 | **Dashboard Revenue Chart is Data-Only** | The controller generates chart data but there's no actual Chart.js or equivalent rendering in the dashboard view. |
| 26 | **No Admin Activity Log** | No audit trail for admin actions (who changed what, when). Important for accountability. |
| 27 | **No Bulk Operations** | Admin can't bulk-update order statuses, bulk-delete products, or bulk-adjust stock. |
| 28 | **No Product Sorting on Storefront** | Customers can filter but not sort by price, popularity, or newest. |
| 29 | **No "Best Sellers" / "Sale" Pages** | No dedicated customer-facing pages for top products or discounted items. |
| 30 | **No Social Sharing** | No share buttons on product pages for Facebook, WhatsApp, etc. |

### 🛠️ Technical Debt

| # | Issue | Details |
|---|-------|---------|
| T1 | **Order model has `$timestamps = false`** | Uses raw `created_at` but no `updated_at`. This means order state changes aren't timestamped. |
| T2 | **Customer model has `$timestamps = false`** | Same issue — no way to track when customer info was last updated. |
| T3 | **Coupon has no `max_uses` or `used_count`** | Coupons can be used unlimited times. No tracking of usage. |
| T4 | **No discount code AJAX validation endpoint** | The checkout form mentions discount code validation, but there's no `/api/validate-coupon` route for real-time feedback. |
| T5 | **Placeholder image is 400 bytes** | The `public/images/placeholder.jpg` is effectively broken (400 bytes). Should be a proper product placeholder. |
| T6 | **`welcome.blade.php` is 72KB** | Default Laravel welcome page still exists at 72KB. Should be removed. |
| T7 | **No API routes** | Everything is web routes. If a mobile app is ever needed, there's no API layer. |
| T8 | **ProductSeeder doesn't use images** | Seeder creates products without images, so the storefront shows placeholders for all seeded products. |

---

## 📊 Summary Scorecard

| Category | Score | Notes |
|----------|-------|-------|
| **Architecture** | ⭐⭐⭐⭐⭐ | Excellent layered architecture with services, repositories, DTOs |
| **Database Design** | ⭐⭐⭐⭐ | Solid schema, proper FKs and indexes. Missing soft deletes. |
| **Payment Integration** | ⭐⭐⭐⭐ | Full Paymob integration with HMAC verification. Missing queue-based retry. |
| **Testing** | ⭐⭐⭐⭐⭐ | Comprehensive test suite covering all layers |
| **Security** | ⭐⭐⭐⭐ | Rate limiting, CSRF, separate auth guard, bcrypt. Missing 2FA and brute-force lockout. |
| **Frontend/UX** | ⭐⭐⭐ | Dark mode, responsive. Missing search, sorting, loading states. |
| **SEO** | ⭐⭐ | Meta titles/descriptions exist. Missing sitemap, structured data, canonical URLs. |
| **Notifications** | ⭐ | No email, no SMS, no WhatsApp. Critical gap. |
| **Internationalization** | ⭐ | English-only in an Arabic-speaking market. |
| **Overall** | ⭐⭐⭐⭐ | **Strong backend, solid architecture, but needs frontend polish and notification layer** |

> [!TIP]
> The **highest-impact improvements** to tackle first would be:
> 1. **Product search on the storefront** — Easy to add, huge UX impact
> 2. **Email order confirmations** — Essential for any e-commerce
> 3. **Fix ShippingService to read from Settings** — Connect existing admin UI to actual logic
> 4. **Add product sorting** — Low effort, high value
> 5. **Arabic language support** — Critical for the target market
