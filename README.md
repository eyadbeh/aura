# Aura

An online clothing store in Arabic and English, built with Laravel for the Egyptian market. Customers check out as guests and pay cash on delivery or by card through Paymob. Staff manage the store from an admin dashboard.

## Features

- **Store:** product search and filters, size and color variants, session cart, coupons, city-based shipping fees and order tracking
- **Checkout:** cash on delivery, or card payment through Paymob
- **Admin:** products, variants, images, categories, orders, customers, coupons and store settings
- **Languages:** Arabic (right to left) and English

## Stack

Laravel 13, PHP 8.4, MySQL 8, Blade, Alpine.js, Tailwind CSS 4, Vite and Pest.

## How it is organized

```
Controllers -> Services -> Repositories -> Eloquent models
```

Controllers handle the request and response. Services hold the business rules, such as `CheckoutService`, `StockService` and `PaymentService`. Repositories hold the queries.

### Design decisions

**Stock is changed under a row lock.** Checkout runs in one database transaction and takes stock with `SELECT ... FOR UPDATE`. If two customers try to buy the last item, one order succeeds and the other rolls back.

**Paymob callbacks are not trusted until they are verified.** `PaymentService::handlePaymobCallback()`:

1. Rebuilds the signed text from the transaction fields and compares the HMAC-SHA512 signature.
2. Finds the payment by Paymob's order id. That id is signed, while `merchant_order_id` is not.
3. Checks that the paid amount equals the order total.
4. Marks the order as paid once, so a repeated callback does not take stock twice.

## Run it locally

You need PHP 8.4 with the GD extension, Composer, Node.js 20.19 or later, and MySQL 8.

```bash
git clone https://github.com/eyadbeh/aura.git
cd aura
composer install
npm install
cp .env.example .env
php artisan key:generate
# create a MySQL database named "aura" and check the DB_ values in .env
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Open http://localhost:8000. The seeded admin account is `admin@aura.com` with the password `password`, at `/admin/login`. Change it before any deployment.

Card payments need the `PAYMOB_` values from your Paymob dashboard. Without `PAYMOB_HMAC_SECRET`, every callback is rejected.

## Tests

```bash
npm run build
php artisan test
```

The suite uses an in-memory SQLite database and does not call Paymob.

## More documentation

- [Technical documentation](DOCUMENTATION.md)
- [Payment service](docs/PaymentService.md)
- [Manual testing guide](MANUAL_TESTING.md)
