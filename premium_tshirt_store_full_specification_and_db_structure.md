# Premium T-Shirt Brand Website — Full Project Specification

## Project Overview
This project is a premium e-commerce website for selling high-quality t-shirts under a personal fashion brand.

The website targets high-end customers (A-Class audience), so the main focus should be:

- Clean luxury design
- Fast and simple shopping experience
- Excellent mobile experience
- Minimal steps during checkout
- Professional product presentation

The website should feel modern, elegant, and premium.

---

# Main Business Goals

The website should help the brand:

1. Display products professionally
2. Increase sales with easy checkout
3. Build trust with customers
4. Create a premium shopping experience
5. Allow the owner to manage products and orders easily

---

# Website Type

This is a:

- Fashion e-commerce website
- Premium clothing brand store
- Guest checkout based store

Customers DO NOT need to create accounts.

---

# Target Audience

The target audience is:

- High-class customers
- Fashion-conscious users
- Users who prefer simple and elegant shopping experiences
- Mobile users

---

# Main Website Features

## 1. Home Page

The homepage should include:

- Premium hero section
- Featured products
- Brand introduction
- Best sellers section
- New arrivals section
- Smooth animations
- Clean modern layout
- Footer with contact/social links

Design style should be:

- Minimal
- Luxury
- Elegant
- Black/white/neutrals preferred
- Focused on product visuals

---

## 2. Product Listing Page

The products page should include:

- Product cards
- Product image
- Product name
- Price
- Quick view button
- Filters:
  - Size
  - Color
  - Price range

Optional:
- Search bar
- Sort by newest/popular

---

## 3. Product Details Page

This is one of the most important pages.

Each product page should include:

- High-quality product images
- Multiple images
- Zoom effect
- Product title
- Price
- Available sizes
- Available colors
- Product description
- Material/fabric information
- Add to cart button
- Related products section

The page should feel premium and clean.

---

# Shopping Cart

The cart should allow users to:

- Add products
- Change quantity
- Remove products
- View total price
- Continue shopping
- Proceed to checkout

The cart experience should be very simple.

---

# Checkout System

## IMPORTANT

The store uses GUEST CHECKOUT.

Customers should NOT be required to create accounts.

The checkout process should be fast and easy.

Required checkout fields:

- Full name
- Phone number
- Address
- City
- Notes (optional)

The process should have minimal steps.

---

# Payment Methods

The website should support:

## 1. Cash on Delivery (COD)

Customers can pay when receiving the order.

---

## 2. Online Payment

Preferred gateway:

- Paymob

The system should support:

- Card payments
- Wallet payments
- Easy secure checkout

---

## 3. Instapay (Optional)

Instapay can be added as a manual payment method.

Flow:

1. Customer places order
2. Website displays Instapay number or QR code
3. Customer transfers money manually
4. Customer uploads payment screenshot
5. Admin reviews payment manually
6. Admin confirms order

This should be considered an OPTIONAL payment method.

---

# Shipping System

The system should support:

- Shipping fee
- Delivery status
- Shipping address
- Order tracking status

Order statuses:

- Pending
- Confirmed
- Preparing
- Shipped
- Delivered
- Cancelled

---

# Admin Dashboard

The admin dashboard should allow the owner to fully manage the store.

---

## Dashboard Features

### 1. Product Management

Admin can:

- Add products
- Edit products
- Delete products
- Upload images
- Add sizes/colors
- Set stock quantity
- Set prices

---

### 2. Order Management

Admin can:

- View all orders
- View customer information
- Update order status
- Confirm payments
- Track orders
- Search orders

---

### 3. Customer Management

Admin can:

- View customer information
- View order history
- Search customers

Even though users do not create accounts, customer data should still be stored.

---

### 4. Analytics

Dashboard analytics should include:

- Total sales
- Total orders
- Best selling products
- Recent orders
- Revenue statistics

---

### 5. Discount System (Optional)

Admin can:

- Create discount codes
- Set expiration dates
- Set discount percentage

---

### 6. Website Settings

Admin can manage:

- Payment methods
- Shipping settings
- Contact information
- Social links
- Homepage banners

---

# Recommended Technical Stack

Frontend:

- Angular OR React
- Tailwind CSS

Backend:

- Node.js + Express
OR
- Laravel

Database:

- MySQL

Authentication:

- Admin authentication only

Hosting:

- VPS or cloud hosting

---

# Database Structure (MySQL)

# 1. admins

```sql
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(150) UNIQUE,
    password VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

# 2. categories

```sql
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

# 3. products

```sql
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(255),
    slug VARCHAR(255) UNIQUE,
    description TEXT,
    material VARCHAR(255),
    price DECIMAL(10,2),
    stock INT DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (category_id) REFERENCES categories(id)
);
```

---

# 4. product_images

```sql
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    image_url VARCHAR(500),

    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE CASCADE
);
```

---

# 5. product_variants

Supports sizes and colors.

```sql
CREATE TABLE product_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    size VARCHAR(20),
    color VARCHAR(50),
    stock INT DEFAULT 0,

    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE CASCADE
);
```

---

# 6. customers

```sql
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255),
    phone VARCHAR(50),
    city VARCHAR(100),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

# 7. orders

```sql
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    total_price DECIMAL(10,2),
    payment_method VARCHAR(50),
    payment_status VARCHAR(50) DEFAULT 'pending',
    order_status VARCHAR(50) DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES customers(id)
);
```

---

# 8. order_items

```sql
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    variant_id INT,
    quantity INT,
    price DECIMAL(10,2),

    FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE,

    FOREIGN KEY (product_id) REFERENCES products(id),

    FOREIGN KEY (variant_id) REFERENCES product_variants(id)
);
```

---

# 9. coupons (Optional)

```sql
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(100) UNIQUE,
    discount_percent INT,
    expires_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

# 10. payments

```sql
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    method VARCHAR(50),
    transaction_id VARCHAR(255),
    payment_proof VARCHAR(500),
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE
);
```

---

# Suggested API Modules

Backend modules:

- Authentication
- Products
- Categories
- Orders
- Customers
- Payments
- Coupons
- Dashboard analytics
- File upload

---

# UX Recommendations

Important UX recommendations:

1. Mobile-first design
2. Fast loading speed
3. Minimal checkout steps
4. Clean typography
5. High-quality product images
6. Smooth animations only
7. Avoid clutter
8. Focus on luxury feeling

---

# SEO Recommendations

- SEO-friendly URLs
- Meta tags
- Optimized images
- Sitemap
- Fast performance
- Responsive design

---

# Security Recommendations

- Hash admin passwords
- Validate all inputs
- Secure payment integration
- Protect admin routes
- Use HTTPS
- Rate limiting for APIs

---

# Future Features (Optional)

Possible future upgrades:

- Customer accounts
- Wishlist
- Reviews and ratings
- Loyalty points
- Multi-language support
- Email notifications
- SMS notifications
- Inventory alerts
- AI product recommendations

---

# Final Vision

The final website should feel:

- Premium
- Elegant
- Fast
- Modern
- Minimal
- Easy to use

The goal is NOT to create a complicated store.

The goal is to create a smooth luxury shopping experience that increases trust and sales.

