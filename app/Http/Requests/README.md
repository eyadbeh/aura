# Form Request Validation Classes

This directory contains Laravel Form Request classes that handle validation for various features of the application.

## CheckoutRequest

Validates checkout form data for guest checkout process.

### Validation Rules

- **fullName**: Required, string, 3-255 characters
- **phone**: Required, must match Egyptian phone format (11 digits starting with 01)
- **address**: Required, string, 10-500 characters
- **city**: Required, must be a valid Egyptian city from predefined list
- **notes**: Optional, string, max 1000 characters
- **paymentMethod**: Required, must be either 'cod' or 'online'
- **discountCode**: Optional, string, max 20 characters

### Egyptian Phone Format

The phone validation uses the regex pattern: `/^01[0-9]{9}$/`

This ensures:
- Exactly 11 digits
- Starts with "01"
- Followed by 9 more digits

Valid examples:
- 01012345678
- 01112345678
- 01212345678

Invalid examples:
- 1234567890 (doesn't start with 01)
- 02012345678 (doesn't start with 01)
- 0101234567 (only 10 digits)
- 01 12345678 (contains space)

### Egyptian Cities

The validation includes a predefined list of 30 major Egyptian cities including:
- Cairo
- Alexandria
- Giza
- Luxor
- Aswan
- And 25 more cities

### Usage

```php
use App\Http\Requests\CheckoutRequest;

public function store(CheckoutRequest $request)
{
    // Data is already validated
    $validated = $request->validated();
    
    // Create CheckoutDTO
    $checkoutData = new CheckoutDTO(
        fullName: $validated['fullName'],
        phone: $validated['phone'],
        address: $validated['address'],
        city: $validated['city'],
        notes: $validated['notes'] ?? null,
        paymentMethod: $validated['paymentMethod'],
        discountCode: $validated['discountCode'] ?? null
    );
    
    // Process checkout...
}
```

### Custom Error Messages

The CheckoutRequest includes custom error messages for better user experience:
- Clear messages for each validation failure
- Specific guidance for phone number format
- Helpful messages for length constraints

### Testing

Unit tests are available in `tests/Unit/CheckoutRequestTest.php` covering:
- All required fields
- Length constraints (min/max)
- Egyptian phone format validation
- City validation
- Payment method validation
- Optional field handling
