<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;

class SettingsController extends Controller
{
    /**
     * Cities available for shipping fee configuration.
     */
    private const CITIES = [
        'Cairo', 'Alexandria', 'Giza', 'Shubra El Kheima', 'Port Said',
        'Suez', 'Luxor', 'Mansoura', 'El-Mahalla El-Kubra', 'Tanta',
        'Asyut', 'Ismailia', 'Faiyum', 'Zagazig', 'Aswan', 'Damietta',
        'Damanhur', 'Minya', 'Beni Suef', 'Qena', 'Sohag', 'Hurghada',
        'Shibin El Kom', 'Banha', 'Kafr El Sheikh', 'Arish', 'Mallawi',
        '10th of Ramadan City', '6th of October City', 'New Cairo',
    ];

    /**
     * Display settings form.
     */
    public function edit()
    {
        $settings = [
            'contact_phone' => Setting::get('contact_phone', ''),
            'contact_email' => Setting::get('contact_email', ''),
            'facebook_url' => Setting::get('facebook_url', ''),
            'instagram_url' => Setting::get('instagram_url', ''),
            'tiktok_url' => Setting::get('tiktok_url', ''),
            'cod_enabled' => Setting::get('cod_enabled', '1'),
            'online_payment_enabled' => Setting::get('online_payment_enabled', '0'),
            'shipping_fee' => Setting::get('shipping_fee', '50'),
            'free_shipping_threshold' => Setting::get('free_shipping_threshold', '1000'),
        ];

        // City-specific shipping fees (stored as JSON)
        $cityShippingFees = json_decode(Setting::get('city_shipping_fees', '{}'), true) ?: [];

        return view('admin.settings.edit', compact('settings', 'cityShippingFees'))->with('cities', self::CITIES);
    }

    /**
     * Update settings.
     */
    public function update(UpdateSettingsRequest $request)
    {
        $validated = $request->validated();

        // Extract city shipping fees before processing other settings
        $cityFees = $request->input('city_fees', []);
        $cityCosts = $request->input('city_costs', []);

        // Build city shipping fees array (only non-empty entries)
        $cityShippingFees = [];
        foreach ($cityFees as $i => $city) {
            $cost = $cityCosts[$i] ?? null;
            if (!empty($city) && is_numeric($cost) && $cost >= 0) {
                $cityShippingFees[$city] = (float) $cost;
            }
        }
        Setting::set('city_shipping_fees', json_encode($cityShippingFees));

        // Remove city_fees/city_costs from validated (they're handled above)
        unset($validated['city_fees'], $validated['city_costs']);

        foreach ($validated as $key => $value) {
            Setting::set($key, $value ?? '');
        }

        return back()->with('success', 'Settings updated successfully.');
    }
}
