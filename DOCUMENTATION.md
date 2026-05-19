# AURA — Technical Documentation

## 1. Project Overview

**AURA** is a premium t-shirt e-commerce platform built with Laravel, targeting the Egyptian market. It features:
- Guest checkout (no user registration required)
- Session-based shopping cart
- Cash on Delivery (COD) + Paymob online payment integration
- Full admin dashboard with analytics
- Bilingual support (English + Arabic with RTL)
- Dark/light mode toggle
- Image optimization pipeline (WebP, multiple sizes)

---

## 2. Architecture Overview

### Tech Stack
| Layer | Technology |
|-------|-----------|
| Framework | Laravel 13.x (PHP 8.4) |
| Frontend | Blade + Alpine.js + Tailwind CSS 4 |
| Build | Vite 8 |
| Database | MySQL |
| Session/Cache | Database-driven |
| Payments | Paymob (Egyptian gateway) |
| Charts | Chart.js 4 (CDN) |
| Fonts | Inter + Noto Sans Arabic |

### Layered Architecture
```
Controllers → Services → Repositories → Eloquent Models
                ↑
        DTOs / Form Requests
```

- **Controllers**: Handle HTTP, validate input, return responses
- **Services**: Business logic (CartService, CheckoutService, StockService, etc.)
- **Repositories**: Data access abstraction (ProductRepository, OrderRepository, etc.)
- **DTOs**: Type-safe data transfer (CheckoutDTO, PaymentResponseDTO)
- **Form Requests**: Server-side validation rules

---

## 3. Folder Structure

```
app/
├── Console/Commands/       # Artisan commands (images:optimize)
├── DTOs/                   # Data Transfer Objects
├── Http/
│   ├── Controllers/        # 6 customer + 8 admin controllers
│   ├── Middleware/          # AdminAuthentication, SetLocale
│   └── Requests/           # 10 Form Request classes
├── Models/                 # 12 Eloquent models
├── Repositories/           # 5 repository classes
└── Services/               # 7 service classes

resources/
├── css/app.css             # Tailwind + custom CSS + RTL
├── js/app.js               # Alpine.js init
└── views/
    ├── layouts/            # app.blade.php (customer)
    ├── admin/              # Admin layout + views
    ├── components/         # navigation, footer, product-card
    ├── products/           # index, show
    ├── cart/               # index
    ├── checkout/           # index, failure
    ├── orders/             # confirmation, track
    ├── search/             # index
    └── errors/             # 404, 500

lang/
├── en/storefront.php       # English translations (~130 keys)
├── ar/storefront.php       # Arabic translations
├── ar/validation.php       # Arabic validation messages
└── ar/pagination.php       # Arabic pagination labels

database/
├── migrations/             # 15 migration files
└── seeders/                # AdminSeeder, ProductSeeder, SettingSeeder
```

---

## 4. Setup Instructions

### Prerequisites
- PHP 8.3+
- Composer
- Node.js 18+
- MySQL 8.0+

### Installation Steps

```bash
# 1. Clone the repo
git clone <repo-url> aura
cd aura

# 2. Install PHP dependencies
composer install

# 3. Install Node dependencies
npm install

# 4. Environment setup
cp .env.example .env
php artisan key:generate

# 5. Configure .env
# Set DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 6. Run migrations
php artisan migrate

# 7. Seed data
php artisan db:seed

# 8. Create storage symlink
php artisan storage:link

# 9. Optimize existing images (optional)
php artisan images:optimize

# 10. Build assets
npm run build

# 11. Start dev server
composer run dev
# OR: php artisan serve (+ npm run dev in another terminal)
```

### Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `DB_*` | MySQL connection | localhost:3306 |
| `PAYMOB_API_KEY` | Paymob API key | (required for online payments) |
| `PAYMOB_INTEGRATION_ID` | Paymob integration ID | — |
| `PAYMOB_IFRAME_ID` | Paymob iframe ID | — |
| `PAYMOB_HMAC_SECRET` | HMAC verification key | — |
| `PAYMOB_BASE_URL` | Paymob API URL | `https://accept.paymob.com/api` |
| `SESSION_DRIVER` | Session storage | `database` |
| `CACHE_STORE` | Cache backend | `database` |

---

## 5. Authentication Flow

### Admin Authentication
1. Admin navigates to `/admin/login`
2. Enters email + password
3. `AuthController@login` validates credentials against `admins` table using `admin` guard
4. On success: session regenerated, lifetime set to 24 hours, redirect to dashboard
5. Rate limited: 5 attempts per minute
6. `AdminAuthentication` middleware protects all `/admin/*` routes (except login)

### Guest Checkout
- No user registration or authentication required
- Customers identified by phone number
- Existing customers are matched by phone; new records created automatically

---

## 6. Authorization System

- **Separate auth guard**: `admin` guard in `config/auth.php` with its own provider
- **Admin model**: Extends `Authenticatable`, stored in `admins` table
- **Middleware**: `AdminAuthentication` checks `Auth::guard('admin')->check()`
- **CSRF**: All forms protected except Paymob callback endpoint

---

## 7. Payment Flow — Paymob Integration

### COD Flow
1. Checkout form submitted with `payment_method = cod`
2. `CheckoutService::processCheckout()`:
   - Validates stock → Creates/finds customer → Calculates totals
   - Creates order with `payment_status = cod_pending`
   - Creates payment record with `method = cod`
   - Decrements stock
   - Clears cart
3. Redirect to order confirmation page

### Online Payment Flow
1. Checkout form submitted with `payment_method = online`
2. `CheckoutService::processCheckout()`:
   - Same validation + order creation
   - Order created with `payment_status = pending`
   - `PaymentService::processOnlinePayment()`:
     a. Authenticates with Paymob API → gets auth token
     b. Registers order with Paymob → gets Paymob order ID
     c. Generates payment key for iframe
3. User redirected to Paymob payment iframe
4. After payment, Paymob sends callback to `POST /checkout/paymob/callback`
5. `PaymentService::handlePaymobCallback()`:
   - Verifies HMAC signature
   - Updates payment and order status
   - On success: decrements stock
6. User redirected to success or failure page

### Security
- HMAC signature verification on all callbacks
- CSRF exception for callback route
- Transaction ID stored for verification
- Idempotent handling (won't double-process)

---

## 8. Admin Dashboard & Analytics

### Metrics Displayed
| Metric | Description |
|--------|-------------|
| Total Revenue | Sum of all paid orders |
| Total Orders | All-time order count |
| Total Customers | All-time customer count |
| Avg Order Value | Revenue / Orders |
| Revenue Today | Paid orders today |
| Revenue This Week | Current week |
| Revenue This Month | Current month |
| Orders Today | Orders placed today |
| Pending Orders | Awaiting confirmation |

### Charts (Chart.js)
- **Revenue Trend**: 30-day line chart showing daily revenue
- **Order Status**: Donut chart showing distribution across statuses

### Dashboard Panels
- Recent Orders (last 10, linked to detail view)
- Low Stock Alerts (variants with stock ≤ 5)
- Best Sellers (top 5 by units sold, with thumbnail images)

---

## 9. Search System

### Architecture
- **Controller**: `SearchController` with `index()` and `suggestions()` methods
- **Repository**: `ProductRepository::search()` and `searchSuggestions()`
- **Routes**: `/search?q=...` (results page), `/search/suggestions?q=...` (AJAX)

### How It Works
- Searches across: product name, description, material, category name
- Uses SQL `LIKE` queries with proper escaping
- Results ordered by featured status, then recency
- Paginated (12 per page) with query string preservation
- Input validated: 2-100 characters

### Live Search (AJAX)
- Debounced at 300ms using Alpine.js `@input.debounce`
- Returns top 5 suggestions with name, price, image, and link
- Dropdown displayed below the search bar
- Throttled: 60 requests/minute

---

## 10. Localization System (i18n)

### Structure
- **Locale switching**: Session-based via `/locale/{locale}` route
- **Middleware**: `SetLocale` reads locale from session, sets `app()->setLocale()`
- **Supported locales**: `en`, `ar`
- **Translation files**: `lang/{locale}/storefront.php` (~130 keys)

### How to Switch Languages
1. Click "عربي" or "EN" in the navbar
2. Route stores locale in session
3. Middleware applies locale on every request
4. All Blade views use `__('storefront.key')` for text

### Adding New Languages
1. Create `lang/{code}/storefront.php` with translations
2. Add locale code to `SetLocale::SUPPORTED` array
3. Add switcher link in navigation

---

## 11. RTL/LTR Handling

### Implementation
- `<html>` tag receives `dir="rtl"` or `dir="ltr"` based on locale
- CSS uses `[dir="rtl"]` selectors for layout overrides:
  - Arabic font (Noto Sans Arabic)
  - Toast animation direction (slide from left instead of right)
  - Admin sidebar positioning (right side in RTL)
  - Margin flipping for admin layout
- Blade views use `start`/`end` logical CSS properties
- Arrow icons conditionally rotated for RTL

### Arabic Font
- Google Fonts: `Noto Sans Arabic` (300-800 weights)
- Loaded conditionally only when locale is `ar`

---

## 12. Image Optimization Pipeline

### Service: `ImageOptimizationService`

**Process for new uploads:**
1. Accept `UploadedFile` via `optimize()` method
2. Create GD image resource from file
3. Convert to WebP (quality 85)
4. Generate 3 sizes:
   - **Thumbnail**: 150×150px (center-cropped for product cards)
   - **Medium**: 600px wide (proportional, for product pages)
   - **Large**: 1200px wide (proportional, for zoom)
5. Store all versions in `storage/app/public/products/optimized/`
6. Return array of URLs for database storage

**Database columns:**
- `image_url` — Original WebP
- `thumbnail_url` — 150×150 cropped
- `medium_url` — 600px wide
- `large_url` — 1200px wide

**Usage in views:**
- Product cards: `$image->getThumbnail()`
- Product detail gallery: `$image->getMedium()`
- Zoom view: `$image->getLarge()`
- All methods fall back to `image_url` if optimized version doesn't exist

**Retroactive optimization:**
```bash
php artisan images:optimize          # Optimize unoptimized images
php artisan images:optimize --force  # Re-optimize all images
```

---

## 13. Deployment Notes

### Production Checklist
1. Set `APP_ENV=production` and `APP_DEBUG=false`
2. Run `php artisan config:cache`
3. Run `php artisan route:cache`
4. Run `php artisan view:cache`
5. Run `npm run build`
6. Set up queue worker: `php artisan queue:work`
7. Ensure `storage/` and `bootstrap/cache/` are writable
8. Run `php artisan storage:link`
9. Configure Paymob credentials in `.env`

### Recommended Server
- PHP 8.3+ with GD extension (WebP support)
- MySQL 8.0+
- Nginx or Apache with mod_rewrite
- SSL certificate (required for Paymob)

---

## 14. Security Considerations

| Measure | Implementation |
|---------|---------------|
| CSRF | All forms protected; Paymob callback exempted |
| Rate Limiting | Login: 5/min, Cart: 100/min, Checkout: 10/hr, Search: 60/min |
| Password Hashing | bcrypt (cost factor 12) via `hashed` cast |
| SQL Injection | Eloquent ORM with parameterized queries |
| XSS Prevention | Blade `{{ }}` auto-escaping; `textContent` for JS |
| Auth Guard | Separate `admin` guard with session-based auth |
| Stock Concurrency | Database row locking (`lockForUpdate`) in transactions |
| Payment Security | HMAC signature verification on Paymob callbacks |
| Session | Database-driven, regenerated on login |

---

## 15. Performance Optimizations

| Optimization | Details |
|-------------|---------|
| Eager Loading | All queries load relationships to prevent N+1 |
| Settings Cache | 1-hour TTL cache for admin settings |
| Image WebP | Smaller file sizes vs JPEG/PNG |
| Responsive Images | Thumbnail/Medium/Large to serve appropriate sizes |
| Lazy Loading | `loading="lazy"` on all product images |
| Asset Bundling | Vite production build with tree-shaking |
| Database Indexes | On slugs, phone numbers, foreign keys |

---

## 16. Testing Information

### Test Suite
- **Framework**: Pest PHP 4
- **Location**: `tests/Unit/` (28 files) and `tests/Feature/` (3 files)
- **Coverage**:
  - All services (Cart, Stock, Checkout, Payment, Shipping, Product, Order)
  - All repositories
  - All models
  - Form request validation
  - Integration tests

### Running Tests
```bash
php artisan test              # Run all tests
php artisan test --filter=CartServiceTest  # Run specific test
```

### Pre-commit Verification
```bash
php artisan test && npm run build
```
