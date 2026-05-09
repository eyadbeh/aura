<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;

class SettingsController extends Controller
{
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
            'twitter_url' => Setting::get('twitter_url', ''),
            'cod_enabled' => Setting::get('cod_enabled', '1'),
            'online_payment_enabled' => Setting::get('online_payment_enabled', '0'),
            'shipping_fee' => Setting::get('shipping_fee', '50'),
            'free_shipping_threshold' => Setting::get('free_shipping_threshold', '1000'),
        ];

        return view('admin.settings.edit', compact('settings'));
    }

    /**
     * Update settings.
     */
    public function update(UpdateSettingsRequest $request)
    {
        $validated = $request->validated();

        foreach ($validated as $key => $value) {
            Setting::set($key, $value ?? '');
        }

        return back()->with('success', 'Settings updated successfully.');
    }
}
