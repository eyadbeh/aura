<?php

namespace App\Services;

use Carbon\Carbon;

class ShippingService
{
    private const FLAT_RATE = 50.00;
    private const FREE_SHIPPING_THRESHOLD = 1000.00;

    /**
     * Calculate shipping fee based on order subtotal.
     * Returns 0.00 if subtotal meets or exceeds free shipping threshold.
     * Otherwise returns flat rate.
     *
     * @param float $subtotal
     * @return float
     */
    public function calculateShippingFee(float $subtotal): float
    {
        return $subtotal >= self::FREE_SHIPPING_THRESHOLD ? 0.00 : self::FLAT_RATE;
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
