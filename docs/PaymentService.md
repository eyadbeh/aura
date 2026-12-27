# PaymentService Documentation

## Overview

The `PaymentService` handles payment processing for both Cash on Delivery (COD) and online payments through the Paymob payment gateway.

## Configuration

Add the following environment variables to your `.env` file:

```env
PAYMOB_API_KEY=your_api_key_here
PAYMOB_INTEGRATION_ID=your_integration_id_here
PAYMOB_IFRAME_ID=your_iframe_id_here
PAYMOB_HMAC_SECRET=your_hmac_secret_here
PAYMOB_BASE_URL=https://accept.paymob.com/api
```

## Methods

### processCOD(Order $order): Payment

Processes a Cash on Delivery payment by creating a payment record with pending status.

**Parameters:**
- `$order` - The order to process payment for

**Returns:** Payment model instance

**Example:**
```php
$paymentService = new PaymentService();
$payment = $paymentService->processCOD($order);
```

### processOnlinePayment(Order $order): PaymentResponseDTO

Processes an online payment through Paymob gateway. Generates a payment key and returns a redirect URL.

**Parameters:**
- `$order` - The order to process payment for

**Returns:** PaymentResponseDTO with success status, redirect URL, and optional error message

**Example:**
```php
$paymentService = new PaymentService();
$result = $paymentService->processOnlinePayment($order);

if ($result->success) {
    return redirect($result->redirectUrl);
} else {
    return back()->withErrors(['payment' => $result->errorMessage]);
}
```

### handlePaymobCallback(array $data): ?Order

Handles the server callback and the browser redirect from Paymob. It verifies the HMAC-SHA512 signature, finds the payment by the signed Paymob order id, checks the amount, and settles the order once.

**Returns:** the matching order, or `null` when the callback was rejected

**Parameters:**
- `$data` - Callback data from Paymob containing transaction details

**Example:**
```php
$paymentService = new PaymentService();
$paymentService->handlePaymobCallback($request->all());
```

### verifyPaymobTransaction(string $transactionId): bool

Verifies a Paymob transaction by querying the Paymob API.

**Parameters:**
- `$transactionId` - The transaction ID to verify

**Returns:** Boolean indicating if the transaction was successful

**Example:**
```php
$paymentService = new PaymentService();
$isValid = $paymentService->verifyPaymobTransaction('txn_123456');
```

## Paymob Integration Flow

1. **Authentication**: Authenticate with Paymob API to get an auth token
2. **Order Registration**: Register the order with Paymob to get a Paymob order ID
3. **Payment Key Generation**: Generate a payment key with order and customer details
4. **Redirect**: Redirect customer to Paymob iframe with the payment key
5. **Callback Handling**: Handle the callback from Paymob after payment attempt
6. **Verification**: Optionally verify the transaction via Paymob API

## Error Handling

The service includes comprehensive error handling:
- All errors are logged with context for debugging
- Failed API requests return user-friendly error messages
- Exceptions are caught and handled gracefully
- Missing orders or payment records are handled without throwing exceptions

## Testing

The service includes 34 unit tests covering:
- COD payment processing
- Online payment processing with Paymob
- Callback handling for success and failure scenarios
- Transaction verification
- Error handling and edge cases
- Integration flows

Run tests with:
```bash
php artisan test --filter=PaymentServiceTest
```

## Security

- HMAC-SHA512 verification for every Paymob callback; unsigned callbacks and a missing secret are rejected
- Orders matched on the signed Paymob order id, never on `merchant_order_id`, which is not signed
- Paid amount compared with the order total
- Secure API key storage in environment variables
- Comprehensive logging for audit trails
- Transaction verification for additional security

## Requirements Validated

This service validates the following requirements:
- 10.1: COD payment method display
- 10.2: COD order creation with payment record
- 10.3: COD payment record creation
- 11.1: Online payment method display
- 11.2: Redirect to Paymob gateway
- 11.3: Send order details to Paymob
- 11.4: Redirect to success page on successful payment
- 11.5: Update order payment status on success
- 11.6: Update payment record on success
- 11.7: Reduce stock on successful payment
- 11.8: Redirect to failure page on failed payment
- 11.9: Retain order for retry on failed payment
