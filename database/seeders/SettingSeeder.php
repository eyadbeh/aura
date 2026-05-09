<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'contact_phone' => '01000000000',
            'contact_email' => 'hello@aura-store.com',
            'facebook_url' => 'https://facebook.com/aurashop',
            'instagram_url' => 'https://instagram.com/aurashop',
            'twitter_url' => '',
            'cod_enabled' => '1',
            'online_payment_enabled' => '0',
            'shipping_fee' => '50',
            'free_shipping_threshold' => '1000',
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
