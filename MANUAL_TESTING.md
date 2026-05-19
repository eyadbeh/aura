# AURA — Manual Testing Checklist

> Each test case includes: ID, description, steps, and expected result.

---

## 1. Authentication Tests

### A1. Admin Login — Valid Credentials
- **Steps**: Navigate to `/admin/login` → Enter valid email/password → Click Login
- **Expected**: Redirect to `/admin` dashboard. Session created.

### A2. Admin Login — Invalid Credentials
- **Steps**: Navigate to `/admin/login` → Enter wrong password → Click Login
- **Expected**: Stay on login page. Error message: "The provided credentials do not match our records."

### A3. Admin Login — Rate Limiting
- **Steps**: Attempt login 6 times in 1 minute with wrong credentials
- **Expected**: 429 Too Many Requests after 5th attempt.

### A4. Admin Logout
- **Steps**: Click "Logout" in admin sidebar
- **Expected**: Session invalidated. Redirect to `/admin/login`.

### A5. Admin Route Protection
- **Steps**: Clear session → Navigate to `/admin` directly
- **Expected**: Redirect to `/admin/login` with message "Please log in to access the dashboard."

### A6. Password Reset
- **Note**: Not implemented. No forgot password functionality exists.

---

## 2. Cart Tests

### C1. Add Item to Cart
- **Steps**: Go to product detail → Select size + color → Click "Add to Cart"
- **Expected**: Toast "Item added to cart". Cart badge updates. No page reload.

### C2. Add Item Without Selection
- **Steps**: Go to product detail → Click "Add to Cart" without selecting size/color
- **Expected**: Button disabled, shows "Please select size and color".

### C3. Add Out-of-Stock Item
- **Steps**: Select a variant with 0 stock → Observe
- **Expected**: "Out of Stock" displayed. Button disabled.

### C4. Update Cart Quantity
- **Steps**: Go to `/cart` → Click + on an item
- **Expected**: Quantity increases. Total recalculates. Page reloads.

### C5. Reduce Cart Quantity to Zero
- **Steps**: Go to `/cart` → Click − until quantity reaches 0
- **Expected**: Item removed from cart.

### C6. Remove Cart Item
- **Steps**: Go to `/cart` → Click trash icon on an item
- **Expected**: Item removed. Toast notification shown. Cart badge updates.

### C7. Cart Persistence
- **Steps**: Add items → Navigate away → Return to `/cart`
- **Expected**: Cart items preserved in session.

### C8. Empty Cart Display
- **Steps**: Remove all items → View `/cart`
- **Expected**: "Your cart is empty" message with "Start Shopping" button.

---

## 3. Checkout Tests

### CH1. Valid COD Checkout
- **Steps**: Add items → Go to checkout → Fill valid info → Select "Cash on Delivery" → Submit
- **Expected**: Order created. Redirect to confirmation page with order number and details.

### CH2. Checkout Validation — Missing Fields
- **Steps**: Submit checkout form with empty fields
- **Expected**: Validation errors shown for each required field.

### CH3. Phone Number Validation
- **Steps**: Enter phone number not starting with `01` or not 11 digits
- **Expected**: Validation error on phone field.

### CH4. City Validation
- **Steps**: Inspect form, manually submit with invalid city value
- **Expected**: Validation error — city must be from predefined list.

### CH5. Insufficient Stock at Checkout
- **Steps**: Add item to cart → Another user/admin reduces stock to 0 → Submit checkout
- **Expected**: Error message about insufficient stock. Order not created.

### CH6. Empty Cart Checkout
- **Steps**: Navigate to `/checkout` with empty cart
- **Expected**: Redirect to cart with appropriate message.

### CH7. Discount Code — Valid
- **Steps**: Enter valid active coupon code → Submit checkout
- **Expected**: Discount applied to total. Order reflects discount amount.

### CH8. Discount Code — Expired
- **Steps**: Enter expired coupon code
- **Expected**: Error message — coupon invalid/expired.

### CH9. Shipping Fee Calculation
- **Steps**: Checkout with subtotal < free shipping threshold
- **Expected**: Shipping fee applied (default 50 EGP).

### CH10. Free Shipping
- **Steps**: Checkout with subtotal ≥ free shipping threshold (default 1000 EGP)
- **Expected**: Shipping = 0. "FREE" label shown.

---

## 4. Payment Tests (Paymob)

### P1. Online Payment — Redirect
- **Steps**: Select "Online Payment" → Submit checkout
- **Expected**: Redirect to Paymob payment iframe. Order created with `pending` status.

### P2. Paymob Callback — Success
- **Steps**: Complete payment on Paymob (sandbox)
- **Expected**: Callback received. Order status → `confirmed`. Payment status → `paid`. Stock decremented.

### P3. Paymob Callback — Failure
- **Steps**: Cancel/fail payment on Paymob
- **Expected**: Redirect to `/checkout/failure`. Order status → `pending`. Stock NOT decremented.

### P4. Paymob Callback — HMAC Verification
- **Steps**: Send forged callback with invalid HMAC
- **Expected**: 403 Forbidden. Order not updated.

### P5. Paymob Callback — Idempotency
- **Steps**: Replay a successful callback
- **Expected**: No duplicate processing. Order unchanged.

---

## 5. Product Management (Admin)

### PM1. Create Product
- **Steps**: Admin → Products → Create → Fill form → Save
- **Expected**: Product created with auto-generated slug. Redirect to edit page.

### PM2. Edit Product
- **Steps**: Admin → Products → Edit → Change name/price → Save
- **Expected**: Product updated. Slug regenerated if name changed.

### PM3. Delete Product
- **Steps**: Admin → Products → Delete
- **Expected**: Product, images (files + DB), and variants deleted.

### PM4. Upload Product Image
- **Steps**: Edit product → Upload JPEG image (< 5MB)
- **Expected**: Image converted to WebP. Thumbnail, medium, large versions created. All stored.

### PM5. Upload Invalid Image
- **Steps**: Upload non-image file or file > 5MB
- **Expected**: Validation error.

### PM6. Add Product Variant
- **Steps**: Edit product → Add variant (Size: L, Color: Black, Stock: 10)
- **Expected**: Variant created. Appears in variant list.

### PM7. Duplicate Variant
- **Steps**: Try adding variant with same size+color as existing
- **Expected**: Validation error — duplicate variant.

### PM8. Update Variant Stock
- **Steps**: Edit variant → Change stock → Save
- **Expected**: Stock updated. Reflected on storefront.

---

## 6. Admin Dashboard Tests

### D1. Dashboard Load
- **Steps**: Login as admin → Navigate to `/admin`
- **Expected**: All metric cards, charts, and lists render correctly.

### D2. Revenue Chart
- **Steps**: Observe revenue trend chart
- **Expected**: Chart.js line chart renders with last 30 days of revenue data.

### D3. Order Status Chart
- **Steps**: Observe donut chart
- **Expected**: Shows distribution of order statuses with correct colors.

### D4. Period Revenue
- **Steps**: Check Today/Week/Month revenue cards
- **Expected**: Values match filtered order data.

### D5. Low Stock Alerts
- **Steps**: Set variant stock to 3 → Reload dashboard
- **Expected**: Variant appears in low stock alerts panel.

### D6. Best Sellers
- **Steps**: Create orders for products → Reload dashboard
- **Expected**: Products ranked by total quantity sold with thumbnails.

---

## 7. Localization Tests

### L1. Switch to Arabic
- **Steps**: Click "عربي" in navbar
- **Expected**: Page reloads. All text in Arabic. Layout switches to RTL.

### L2. Switch Back to English
- **Steps**: Click "EN" in navbar (while in Arabic mode)
- **Expected**: Page reloads. All text in English. Layout switches to LTR.

### L3. Arabic Persistence
- **Steps**: Switch to Arabic → Navigate to different pages
- **Expected**: Arabic locale persists across all pages.

### L4. RTL Navigation
- **Steps**: Switch to Arabic → Observe navigation
- **Expected**: Logo on right, links on left, search/cart on left (mirrored).

### L5. RTL Product Cards
- **Steps**: Switch to Arabic → View product listing
- **Expected**: Cards display correctly. "Featured" badge on right side. Text right-aligned.

### L6. Arabic Search
- **Steps**: Switch to Arabic → Search for a product
- **Expected**: Search bar works. Results page shows Arabic headings.

### L7. RTL Forms
- **Steps**: Switch to Arabic → Go to checkout form
- **Expected**: Labels right-aligned. Input fields read correctly. Form submits normally.

### L8. Arabic Validation Messages
- **Steps**: Switch to Arabic → Submit invalid checkout form
- **Expected**: Error messages in Arabic.

### L9. Arabic Pagination
- **Steps**: Switch to Arabic → Browse products → Navigate pages
- **Expected**: Pagination uses "السابق" / "التالي".

### L10. Arabic Order Tracking
- **Steps**: Switch to Arabic → Track order → View timeline
- **Expected**: Status labels in Arabic (قيد الانتظار, تم التأكيد, etc.).

---

## 8. RTL-Specific Tests

### R1. Admin Sidebar RTL
- **Steps**: Switch to Arabic → Navigate to admin panel
- **Expected**: Sidebar appears on the right side.

### R2. Toast Notifications RTL
- **Steps**: In Arabic mode → Add item to cart
- **Expected**: Toast slides in from the LEFT side (not right).

### R3. Arrow Icons RTL
- **Steps**: In Arabic mode → Check "Shop Now" button, "View All Products"
- **Expected**: Arrow icons point LEFT (direction reversed).

### R4. Admin Sidebar Mobile RTL
- **Steps**: In Arabic mode → Resize browser to mobile → Open sidebar
- **Expected**: Sidebar slides from the RIGHT side.

---

## 9. Responsive / Mobile Tests

### M1. Mobile Navigation
- **Steps**: Resize to 375px → Click hamburger menu
- **Expected**: Mobile menu slides down with links.

### M2. Mobile Product Grid
- **Steps**: View products on mobile
- **Expected**: Single column layout. Cards take full width.

### M3. Mobile Search
- **Steps**: Click search icon on mobile → Type query
- **Expected**: Full-width search bar. Suggestions dropdown works.

### M4. Mobile Cart
- **Steps**: View cart on mobile
- **Expected**: Items stacked vertically. Quantity controls accessible.

### M5. Mobile Checkout
- **Steps**: Complete checkout on mobile
- **Expected**: Form fields full width. Submit button accessible.

### M6. Mobile Admin Dashboard
- **Steps**: Open admin on mobile
- **Expected**: Sidebar hidden by default. Hamburger menu works. Cards stack.

### M7. Tablet Product Grid
- **Steps**: View products on tablet (768px)
- **Expected**: 2-column grid layout.

---

## 10. Security Tests

### S1. CSRF Token
- **Steps**: Inspect any form → Check for `_token` field
- **Expected**: CSRF token present in all forms.

### S2. Cart Rate Limiting
- **Steps**: Rapidly add items to cart (> 100 requests/minute)
- **Expected**: 429 Too Many Requests after limit exceeded.

### S3. Checkout Rate Limiting
- **Steps**: Rapidly submit checkout (> 10 requests/hour)
- **Expected**: 429 Too Many Requests after limit exceeded.

### S4. XSS Prevention
- **Steps**: Enter `<script>alert('xss')</script>` in product name search
- **Expected**: Input escaped. No script execution.

### S5. Admin Auth Bypass
- **Steps**: Try accessing `/admin/products` without login
- **Expected**: Redirect to login page.

### S6. Order ID Guessing
- **Steps**: Try accessing `/checkout/success/999` without checkout session
- **Expected**: Denied access — order confirmation is session-gated.

---

## 11. Validation Tests

### V1. Search — Too Short
- **Steps**: Search with 1 character
- **Expected**: Validation error — minimum 2 characters.

### V2. Search — Too Long
- **Steps**: Search with 101+ characters
- **Expected**: Validation error — maximum 100 characters.

### V3. Product Price Filters
- **Steps**: Enter non-numeric value in min/max price
- **Expected**: Validation catches invalid input.

### V4. Checkout Phone Format
- **Steps**: Enter `02123456789` (not starting with 01)
- **Expected**: Validation error on phone field.

---

## 12. Edge Cases

### E1. Concurrent Stock Purchase
- **Steps**: Two users add same last-stock item → Both checkout simultaneously
- **Expected**: One succeeds, other gets stock error. No overselling due to row locking.

### E2. Browser Back After Checkout
- **Steps**: Complete checkout → Press browser back
- **Expected**: Cart is empty. Cannot re-submit.

### E3. Session Expiry
- **Steps**: Add items to cart → Wait for session to expire → Try checkout
- **Expected**: Cart empty. Redirect to cart page.

### E4. Product Deletion Mid-Cart
- **Steps**: Add product to cart → Admin deletes product → View cart
- **Expected**: Graceful handling — removed item or error message.

### E5. Image Upload — GD Not Supported Format
- **Steps**: Upload TIFF or BMP image
- **Expected**: Fallback — stored as-is without optimization.

---

## 13. Image Optimization Tests

### I1. JPEG Upload
- **Steps**: Upload JPEG product image
- **Expected**: Converted to WebP. 3 sizes generated (150px, 600px, 1200px).

### I2. PNG Upload
- **Steps**: Upload PNG product image
- **Expected**: Same WebP conversion and resizing.

### I3. Small Image Upload
- **Steps**: Upload image smaller than 600px wide
- **Expected**: Medium/Large versions not upscaled. Original dimensions preserved.

### I4. Existing Image Optimization
- **Steps**: Run `php artisan images:optimize`
- **Expected**: All unoptimized images processed. Progress bar shown.

### I5. Force Re-optimization
- **Steps**: Run `php artisan images:optimize --force`
- **Expected**: All images re-processed, including already optimized ones.

---

## 14. Failure Scenarios

### F1. Database Connection Lost
- **Steps**: Stop MySQL → Try to load storefront
- **Expected**: 500 error page rendered (not raw exception).

### F2. Paymob API Down
- **Steps**: Set invalid Paymob API key → Attempt online payment
- **Expected**: Error handled gracefully. User shown error message.

### F3. File Storage Full
- **Steps**: Fill disk → Try uploading image
- **Expected**: Error message — upload failed.

### F4. Invalid Paymob Callback
- **Steps**: Send POST to `/checkout/paymob/callback` with garbage data
- **Expected**: 403 or 400 response. No order changes.

---

## Test Execution Notes

- **Environment**: Test against local development with seeded data
- **Paymob**: Use sandbox credentials for payment tests
- **Database**: Run `php artisan migrate:fresh --seed` before full test run
- **Browser**: Test on Chrome, Firefox, Safari. Test mobile on actual device or DevTools
- **RTL**: Test Arabic on Chrome (best RTL support) and Safari
