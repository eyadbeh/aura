<?php

use App\Models\Setting;
use App\Services\ShippingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->shippingService = new ShippingService();

    // Seed default shipping settings (matching the original hardcoded values)
    Setting::set('shipping_fee', '50');
    Setting::set('free_shipping_threshold', '1000');
});

describe('calculateShippingFee', function () {
    test('it returns flat rate for subtotal below free shipping threshold', function () {
        $fee = $this->shippingService->calculateShippingFee(500.00);

        expect($fee)->toBe(50.00);
    });

    test('it returns flat rate for subtotal just below free shipping threshold', function () {
        $fee = $this->shippingService->calculateShippingFee(999.99);

        expect($fee)->toBe(50.00);
    });

    test('it returns zero for subtotal exactly at free shipping threshold', function () {
        $fee = $this->shippingService->calculateShippingFee(1000.00);

        expect($fee)->toBe(0.00);
    });

    test('it returns zero for subtotal above free shipping threshold', function () {
        $fee = $this->shippingService->calculateShippingFee(1500.00);

        expect($fee)->toBe(0.00);
    });

    test('it returns flat rate for zero subtotal', function () {
        $fee = $this->shippingService->calculateShippingFee(0.00);

        expect($fee)->toBe(50.00);
    });

    test('it returns flat rate for very small subtotal', function () {
        $fee = $this->shippingService->calculateShippingFee(0.01);

        expect($fee)->toBe(50.00);
    });

    test('it returns zero for very large subtotal', function () {
        $fee = $this->shippingService->calculateShippingFee(10000.00);

        expect($fee)->toBe(0.00);
    });

    test('it handles decimal subtotals correctly', function () {
        $fee = $this->shippingService->calculateShippingFee(299.99);

        expect($fee)->toBe(50.00);
    });

    test('it returns zero for subtotal slightly above threshold', function () {
        $fee = $this->shippingService->calculateShippingFee(1000.01);

        expect($fee)->toBe(0.00);
    });
});

describe('estimateDeliveryDate', function () {
    test('it returns delivery date between 3-5 business days for Cairo', function () {
        $testDate = Carbon::parse('2025-01-20 10:00:00'); // Monday
        Carbon::setTestNow($testDate);

        // Test multiple times to ensure it's always in the correct range
        for ($i = 0; $i < 5; $i++) {
            $deliveryDate = $this->shippingService->estimateDeliveryDate('Cairo');

            // Should be at least 3 weekdays ahead
            $minDate = $testDate->copy()->addWeekdays(3);
            // Should be at most 5 weekdays ahead
            $maxDate = $testDate->copy()->addWeekdays(5);

            expect($deliveryDate->greaterThanOrEqualTo($minDate))->toBeTrue()
                ->and($deliveryDate->lessThanOrEqualTo($maxDate))->toBeTrue();
        }
    });

    test('it returns delivery date between 5-7 business days for other cities', function () {
        $testDate = Carbon::parse('2025-01-20 10:00:00'); // Monday
        Carbon::setTestNow($testDate);

        // Test multiple times to ensure it's always in the correct range
        for ($i = 0; $i < 5; $i++) {
            $deliveryDate = $this->shippingService->estimateDeliveryDate('Alexandria');

            // Should be at least 5 weekdays ahead
            $minDate = $testDate->copy()->addWeekdays(5);
            // Should be at most 7 weekdays ahead
            $maxDate = $testDate->copy()->addWeekdays(7);

            expect($deliveryDate->greaterThanOrEqualTo($minDate))->toBeTrue()
                ->and($deliveryDate->lessThanOrEqualTo($maxDate))->toBeTrue();
        }
    });

    test('it returns Carbon instance', function () {
        $deliveryDate = $this->shippingService->estimateDeliveryDate('Cairo');

        expect($deliveryDate)->toBeInstanceOf(Carbon::class);
    });

    test('it returns future date for Cairo', function () {
        $now = now();
        $deliveryDate = $this->shippingService->estimateDeliveryDate('Cairo');

        expect($deliveryDate->greaterThan($now))->toBeTrue();
    });

    test('it returns future date for other cities', function () {
        $now = now();
        $deliveryDate = $this->shippingService->estimateDeliveryDate('Giza');

        expect($deliveryDate->greaterThan($now))->toBeTrue();
    });

    test('it handles case-sensitive city name for Cairo', function () {
        $testDate = Carbon::parse('2025-01-20 10:00:00');
        Carbon::setTestNow($testDate);

        $deliveryDate = $this->shippingService->estimateDeliveryDate('Cairo');

        // Should be in 3-5 weekdays range
        $minDate = $testDate->copy()->addWeekdays(3);
        $maxDate = $testDate->copy()->addWeekdays(5);

        expect($deliveryDate->greaterThanOrEqualTo($minDate))->toBeTrue()
            ->and($deliveryDate->lessThanOrEqualTo($maxDate))->toBeTrue();
    });

    test('it treats non-Cairo cities with longer delivery time', function () {
        $testDate = Carbon::parse('2025-01-20 10:00:00');
        Carbon::setTestNow($testDate);

        $deliveryDate = $this->shippingService->estimateDeliveryDate('Aswan');

        // Should be in 5-7 weekdays range
        $minDate = $testDate->copy()->addWeekdays(5);
        $maxDate = $testDate->copy()->addWeekdays(7);

        expect($deliveryDate->greaterThanOrEqualTo($minDate))->toBeTrue()
            ->and($deliveryDate->lessThanOrEqualTo($maxDate))->toBeTrue();
    });

    test('it skips weekends when calculating business days for Cairo', function () {
        $testDate = Carbon::parse('2025-01-23 10:00:00'); // Thursday
        Carbon::setTestNow($testDate);

        $deliveryDate = $this->shippingService->estimateDeliveryDate('Cairo');

        // Should be in 3-5 weekdays range from Thursday
        $minDate = $testDate->copy()->addWeekdays(3);
        $maxDate = $testDate->copy()->addWeekdays(5);

        expect($deliveryDate->greaterThanOrEqualTo($minDate))->toBeTrue()
            ->and($deliveryDate->lessThanOrEqualTo($maxDate))->toBeTrue();
    });

    test('it skips weekends when calculating business days for other cities', function () {
        $testDate = Carbon::parse('2025-01-23 10:00:00'); // Thursday
        Carbon::setTestNow($testDate);

        $deliveryDate = $this->shippingService->estimateDeliveryDate('Luxor');

        // Should be in 5-7 weekdays range from Thursday
        $minDate = $testDate->copy()->addWeekdays(5);
        $maxDate = $testDate->copy()->addWeekdays(7);

        expect($deliveryDate->greaterThanOrEqualTo($minDate))->toBeTrue()
            ->and($deliveryDate->lessThanOrEqualTo($maxDate))->toBeTrue();
    });
});

describe('edge cases', function () {
    test('it handles negative subtotal gracefully', function () {
        $fee = $this->shippingService->calculateShippingFee(-100.00);

        expect($fee)->toBe(50.00);
    });

    test('it handles empty string city name', function () {
        $testDate = Carbon::parse('2025-01-20 10:00:00');
        Carbon::setTestNow($testDate);

        $deliveryDate = $this->shippingService->estimateDeliveryDate('');

        // Empty string is not Cairo, so should use 5-7 days
        $minDate = $testDate->copy()->addWeekdays(5);
        $maxDate = $testDate->copy()->addWeekdays(7);

        expect($deliveryDate->greaterThanOrEqualTo($minDate))->toBeTrue()
            ->and($deliveryDate->lessThanOrEqualTo($maxDate))->toBeTrue();
    });

    test('it handles lowercase cairo differently than Cairo', function () {
        $testDate = Carbon::parse('2025-01-20 10:00:00');
        Carbon::setTestNow($testDate);

        // Test multiple times to ensure consistency
        for ($i = 0; $i < 5; $i++) {
            $deliveryDate = $this->shippingService->estimateDeliveryDate('cairo');

            // lowercase 'cairo' is not 'Cairo', so should use 5-7 days
            $minDate = $testDate->copy()->addWeekdays(5);
            $maxDate = $testDate->copy()->addWeekdays(7);

            expect($deliveryDate->greaterThanOrEqualTo($minDate))->toBeTrue()
                ->and($deliveryDate->lessThanOrEqualTo($maxDate))->toBeTrue();
        }
    });
});

describe('integration scenarios', function () {
    test('it calculates correct fee for typical order below threshold', function () {
        $subtotal = 750.00;
        $fee = $this->shippingService->calculateShippingFee($subtotal);

        expect($fee)->toBe(50.00);
    });

    test('it calculates correct fee for typical order above threshold', function () {
        $subtotal = 1250.00;
        $fee = $this->shippingService->calculateShippingFee($subtotal);

        expect($fee)->toBe(0.00);
    });

    test('it provides consistent delivery estimates for same city', function () {
        $testDate = Carbon::parse('2025-01-20 10:00:00');
        Carbon::setTestNow($testDate);

        // Test multiple times
        for ($i = 0; $i < 5; $i++) {
            $date1 = $this->shippingService->estimateDeliveryDate('Cairo');
            $date2 = $this->shippingService->estimateDeliveryDate('Cairo');

            // Both should be in the same range (3-5 business days)
            $minDate = $testDate->copy()->addWeekdays(3);
            $maxDate = $testDate->copy()->addWeekdays(5);

            expect($date1->greaterThanOrEqualTo($minDate))->toBeTrue()
                ->and($date1->lessThanOrEqualTo($maxDate))->toBeTrue()
                ->and($date2->greaterThanOrEqualTo($minDate))->toBeTrue()
                ->and($date2->lessThanOrEqualTo($maxDate))->toBeTrue();
        }
    });

    test('it respects dynamic settings from admin panel', function () {
        // Admin changes shipping fee to 75 and threshold to 500
        Setting::set('shipping_fee', '75');
        Setting::set('free_shipping_threshold', '500');

        expect($this->shippingService->calculateShippingFee(400.00))->toBe(75.00)
            ->and($this->shippingService->calculateShippingFee(500.00))->toBe(0.00)
            ->and($this->shippingService->calculateShippingFee(600.00))->toBe(0.00);
    });

    test('it returns city-specific fee when configured', function () {
        Setting::set('city_shipping_fees', json_encode([
            'Cairo' => 30,
            'Alexandria' => 60,
        ]));

        expect($this->shippingService->calculateShippingFee(500.00, 'Cairo'))->toBe(30.00)
            ->and($this->shippingService->calculateShippingFee(500.00, 'Alexandria'))->toBe(60.00);
    });

    test('it falls back to default fee for unconfigured cities', function () {
        Setting::set('city_shipping_fees', json_encode([
            'Cairo' => 30,
        ]));

        // Giza is not configured, should use default 50
        expect($this->shippingService->calculateShippingFee(500.00, 'Giza'))->toBe(50.00);
    });

    test('free shipping threshold overrides city-specific fee', function () {
        Setting::set('city_shipping_fees', json_encode([
            'Cairo' => 30,
        ]));

        // Subtotal >= threshold means free shipping regardless of city
        expect($this->shippingService->calculateShippingFee(1000.00, 'Cairo'))->toBe(0.00);
    });

    test('getCityShippingFees returns configured fees', function () {
        $fees = ['Cairo' => 30, 'Alexandria' => 60];
        Setting::set('city_shipping_fees', json_encode($fees));

        expect($this->shippingService->getCityShippingFees())->toBe($fees);
    });

    test('getCityShippingFees returns empty array when not configured', function () {
        expect($this->shippingService->getCityShippingFees())->toBe([]);
    });
});
