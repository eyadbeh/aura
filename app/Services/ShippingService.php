<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;

class ShippingService
{
    /**
     * Calculate shipping fee based on order subtotal and city.
     * Each city can have its own fee configured in admin settings.
     * Falls back to the default flat rate for unconfigured cities.
     * Returns 0.00 if subtotal meets or exceeds the free-shipping threshold.
     *
     * @param float $subtotal
     * @param string|null $city
     * @return float
     */
    public function calculateShippingFee(float $subtotal, ?string $city = null): float
    {
        $threshold = (float) Setting::get('free_shipping_threshold', 1000);

        if ($subtotal >= $threshold) {
            return 0.00;
        }

        // Check for city-specific fee
        if ($city) {
            $cityFees = $this->getCityShippingFees();
            if (isset($cityFees[$city])) {
                return (float) $cityFees[$city];
            }
        }

        // Fallback to default flat rate
        return (float) Setting::get('shipping_fee', 50);
    }

    /**
     * Get all city-specific shipping fees from settings.
     * Stored as JSON in the 'city_shipping_fees' setting.
     *
     * @return array<string, float>
     */
    public function getCityShippingFees(): array
    {
        $json = Setting::get('city_shipping_fees', '{}');
        $fees = json_decode($json, true);

        return is_array($fees) ? $fees : [];
    }

    /**
     * Estimate delivery date based on customer's city.
     * Cairo: 3-5 business days
     * Other cities: 5-7 business days
     *
     * @param string $city
     * @return Carbon
     */
    public function estimateDeliveryDate(string $city): Carbon
    {
        $daysToAdd = $city === 'Cairo' ? rand(3, 5) : rand(5, 7);
        return now()->addWeekdays($daysToAdd);
    }
}
