<?php

namespace Tests\Unit;

use App\Http\Requests\CheckoutRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CheckoutRequestTest extends TestCase
{
    /**
     * Test that valid checkout data passes validation.
     */
    public function test_valid_checkout_data_passes_validation(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
            'notes' => 'Please call before delivery',
            'paymentMethod' => 'cod',
            'discountCode' => 'SUMMER2024',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->passes());
    }

    /**
     * Test that full name is required.
     */
    public function test_full_name_is_required(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('fullName'));
    }

    /**
     * Test that full name must be at least 3 characters.
     */
    public function test_full_name_minimum_length(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'AB',
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('fullName'));
    }

    /**
     * Test that full name must not exceed 255 characters.
     */
    public function test_full_name_maximum_length(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => str_repeat('A', 256),
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('fullName'));
    }

    /**
     * Test that phone number is required.
     */
    public function test_phone_is_required(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('phone'));
    }

    /**
     * Test that phone number must match Egyptian format (11 digits starting with 01).
     */
    public function test_phone_must_match_egyptian_format(): void
    {
        $request = new CheckoutRequest();

        // Test invalid formats
        $invalidPhones = [
            '1234567890',      // 10 digits
            '012345678901',    // 12 digits
            '02012345678',     // Doesn't start with 01
            '11012345678',     // Doesn't start with 01
            '0101234567',      // Only 10 digits
            'abcdefghijk',     // Non-numeric
            '01 12345678',     // Contains space
            '01-12345678',     // Contains dash
        ];

        foreach ($invalidPhones as $phone) {
            $data = [
                'fullName' => 'Ahmed Mohamed',
                'phone' => $phone,
                'address' => '123 Main Street, Nasr City',
                'city' => 'Cairo',
                'paymentMethod' => 'cod',
            ];

            $validator = Validator::make($data, $request->rules());

            $this->assertFalse($validator->passes(), "Phone '{$phone}' should be invalid");
            $this->assertTrue($validator->errors()->has('phone'));
        }

        // Test valid formats
        $validPhones = [
            '01012345678',
            '01112345678',
            '01212345678',
            '01512345678',
            '01012345679',
        ];

        foreach ($validPhones as $phone) {
            $data = [
                'fullName' => 'Ahmed Mohamed',
                'phone' => $phone,
                'address' => '123 Main Street, Nasr City',
                'city' => 'Cairo',
                'paymentMethod' => 'cod',
            ];

            $validator = Validator::make($data, $request->rules());

            $this->assertTrue($validator->passes(), "Phone '{$phone}' should be valid");
        }
    }

    /**
     * Test that address is required.
     */
    public function test_address_is_required(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('address'));
    }

    /**
     * Test that address must be at least 10 characters.
     */
    public function test_address_minimum_length(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => 'Short',
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('address'));
    }

    /**
     * Test that address must not exceed 500 characters.
     */
    public function test_address_maximum_length(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => str_repeat('A', 501),
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('address'));
    }

    /**
     * Test that city is required.
     */
    public function test_city_is_required(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('city'));
    }

    /**
     * Test that city must be a valid Egyptian city.
     */
    public function test_city_must_be_valid_egyptian_city(): void
    {
        $request = new CheckoutRequest();

        // Test invalid city
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => '123 Main Street',
            'city' => 'New York',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('city'));

        // Test valid cities
        $validCities = ['Cairo', 'Alexandria', 'Giza', 'Luxor', 'Aswan'];

        foreach ($validCities as $city) {
            $data['city'] = $city;
            $validator = Validator::make($data, $request->rules());

            $this->assertTrue($validator->passes(), "City '{$city}' should be valid");
        }
    }

    /**
     * Test that notes field is optional.
     */
    public function test_notes_is_optional(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->passes());
    }

    /**
     * Test that payment method is required.
     */
    public function test_payment_method_is_required(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('paymentMethod'));
    }

    /**
     * Test that payment method must be either 'cod' or 'online'.
     */
    public function test_payment_method_must_be_valid(): void
    {
        $request = new CheckoutRequest();

        // Test invalid payment method
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
            'paymentMethod' => 'invalid',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('paymentMethod'));

        // Test valid payment methods
        foreach (['cod', 'online'] as $method) {
            $data['paymentMethod'] = $method;
            $validator = Validator::make($data, $request->rules());

            $this->assertTrue($validator->passes(), "Payment method '{$method}' should be valid");
        }
    }

    /**
     * Test that discount code is optional.
     */
    public function test_discount_code_is_optional(): void
    {
        $request = new CheckoutRequest();
        $data = [
            'fullName' => 'Ahmed Mohamed',
            'phone' => '01012345678',
            'address' => '123 Main Street, Nasr City',
            'city' => 'Cairo',
            'paymentMethod' => 'cod',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->passes());
    }
}
