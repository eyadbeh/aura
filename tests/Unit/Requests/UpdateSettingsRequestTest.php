<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Admin\UpdateSettingsRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateSettingsRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that contact phone must match Egyptian phone format.
     */
    public function test_contact_phone_must_match_egyptian_format(): void
    {
        $request = new UpdateSettingsRequest();

        // Test invalid formats
        $invalidPhones = [
            '12345678901',  // Doesn't start with 01
            '0123456789',   // Only 10 digits
            '012345678901', // 12 digits
            '01-234-567-890', // Contains dashes
            '01 234 567 890', // Contains spaces
        ];

        foreach ($invalidPhones as $phone) {
            $validator = Validator::make(
                ['contact_phone' => $phone],
                $request->rules()
            );
            $this->assertTrue($validator->fails(), "Phone {$phone} should fail validation");
            $this->assertArrayHasKey('contact_phone', $validator->errors()->toArray());
        }
    }

    /**
     * Test that valid Egyptian phone numbers pass validation.
     */
    public function test_valid_egyptian_phone_passes_validation(): void
    {
        $request = new UpdateSettingsRequest();

        $validPhones = [
            '01012345678',
            '01112345678',
            '01212345678',
            '01512345678',
        ];

        foreach ($validPhones as $phone) {
            $validator = Validator::make(
                ['contact_phone' => $phone],
                $request->rules()
            );
            $this->assertFalse($validator->fails(), "Phone {$phone} should pass validation");
        }
    }

    /**
     * Test that contact email must be valid email format.
     */
    public function test_contact_email_must_be_valid_format(): void
    {
        $request = new UpdateSettingsRequest();

        // Test invalid emails
        $invalidEmails = [
            'notanemail',
            'missing@domain',
            '@nodomain.com',
            'spaces in@email.com',
        ];

        foreach ($invalidEmails as $email) {
            $validator = Validator::make(
                ['contact_email' => $email],
                $request->rules()
            );
            $this->assertTrue($validator->fails(), "Email {$email} should fail validation");
            $this->assertArrayHasKey('contact_email', $validator->errors()->toArray());
        }
    }

    /**
     * Test that valid email addresses pass validation.
     */
    public function test_valid_email_passes_validation(): void
    {
        $request = new UpdateSettingsRequest();

        $validEmails = [
            'contact@example.com',
            'info@store.co.uk',
            'support+help@domain.org',
        ];

        foreach ($validEmails as $email) {
            $validator = Validator::make(
                ['contact_email' => $email],
                $request->rules()
            );
            $this->assertFalse($validator->fails(), "Email {$email} should pass validation");
        }
    }

    /**
     * Test that social media URLs must be valid URLs.
     */
    public function test_social_media_urls_must_be_valid(): void
    {
        $request = new UpdateSettingsRequest();

        // Test invalid URLs
        $invalidUrls = [
            'not-a-url',
            'facebook.com/page',
            'htp://invalid-protocol.com',
        ];

        $urlFields = ['facebook_url', 'instagram_url', 'twitter_url'];

        foreach ($urlFields as $field) {
            foreach ($invalidUrls as $url) {
                $validator = Validator::make(
                    [$field => $url],
                    $request->rules()
                );
                $this->assertTrue($validator->fails(), "URL {$url} in {$field} should fail validation");
                $this->assertArrayHasKey($field, $validator->errors()->toArray());
            }
        }
    }

    /**
     * Test that valid URLs pass validation.
     */
    public function test_valid_urls_pass_validation(): void
    {
        $request = new UpdateSettingsRequest();

        $validUrls = [
            'https://facebook.com/page',
            'https://www.instagram.com/profile',
            'http://twitter.com/handle',
        ];

        $urlFields = ['facebook_url', 'instagram_url', 'twitter_url'];

        foreach ($urlFields as $field) {
            foreach ($validUrls as $url) {
                $validator = Validator::make(
                    [$field => $url],
                    $request->rules()
                );
                $this->assertFalse($validator->fails(), "URL {$url} in {$field} should pass validation");
            }
        }
    }

    /**
     * Test that shipping fee must be numeric and non-negative.
     */
    public function test_shipping_fee_validation(): void
    {
        $request = new UpdateSettingsRequest();

        // Test invalid values
        $validator = Validator::make(
            ['shipping_fee' => -1],
            $request->rules()
        );
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('shipping_fee', $validator->errors()->toArray());

        // Test valid values
        $validator = Validator::make(
            ['shipping_fee' => 50.00],
            $request->rules()
        );
        $this->assertFalse($validator->fails());

        $validator = Validator::make(
            ['shipping_fee' => 0],
            $request->rules()
        );
        $this->assertFalse($validator->fails());
    }

    /**
     * Test that free shipping threshold must be numeric and non-negative.
     */
    public function test_free_shipping_threshold_validation(): void
    {
        $request = new UpdateSettingsRequest();

        // Test invalid values
        $validator = Validator::make(
            ['free_shipping_threshold' => -1],
            $request->rules()
        );
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('free_shipping_threshold', $validator->errors()->toArray());

        // Test valid values
        $validator = Validator::make(
            ['free_shipping_threshold' => 1000.00],
            $request->rules()
        );
        $this->assertFalse($validator->fails());

        $validator = Validator::make(
            ['free_shipping_threshold' => 0],
            $request->rules()
        );
        $this->assertFalse($validator->fails());
    }

    /**
     * Test that payment method flags must be boolean.
     */
    public function test_payment_method_flags_must_be_boolean(): void
    {
        $request = new UpdateSettingsRequest();

        // Test valid boolean values
        $validator = Validator::make(
            ['cod_enabled' => true, 'online_payment_enabled' => false],
            $request->rules()
        );
        $this->assertFalse($validator->fails());

        $validator = Validator::make(
            ['cod_enabled' => 1, 'online_payment_enabled' => 0],
            $request->rules()
        );
        $this->assertFalse($validator->fails());
    }

    /**
     * Test that all fields are optional (nullable).
     */
    public function test_all_fields_are_optional(): void
    {
        $request = new UpdateSettingsRequest();
        $validator = Validator::make(
            [],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    /**
     * Test complete valid settings data passes validation.
     */
    public function test_complete_valid_settings_pass_validation(): void
    {
        $request = new UpdateSettingsRequest();
        $validator = Validator::make(
            [
                'contact_phone' => '01012345678',
                'contact_email' => 'contact@store.com',
                'facebook_url' => 'https://facebook.com/store',
                'instagram_url' => 'https://instagram.com/store',
                'twitter_url' => 'https://twitter.com/store',
                'shipping_fee' => 50.00,
                'free_shipping_threshold' => 1000.00,
                'cod_enabled' => true,
                'online_payment_enabled' => true,
            ],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }
}
