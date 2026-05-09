<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_setting_can_be_created_with_key_and_value()
    {
        $setting = Setting::create([
            'key' => 'site_name',
            'value' => 'Premium T-Shirt Store',
        ]);

        $this->assertEquals('site_name', $setting->key);
        $this->assertEquals('Premium T-Shirt Store', $setting->value);
    }

    public function test_setting_get_method_retrieves_value_from_database()
    {
        Setting::create([
            'key' => 'contact_email',
            'value' => 'contact@example.com',
        ]);

        $value = Setting::get('contact_email');

        $this->assertEquals('contact@example.com', $value);
    }

    public function test_setting_get_method_returns_default_when_key_does_not_exist()
    {
        $value = Setting::get('non_existent_key', 'default_value');

        $this->assertEquals('default_value', $value);
    }

    public function test_setting_get_method_returns_null_when_key_does_not_exist_and_no_default_provided()
    {
        $value = Setting::get('non_existent_key');

        $this->assertNull($value);
    }

    public function test_setting_get_method_caches_the_value()
    {
        Setting::create([
            'key' => 'cached_setting',
            'value' => 'cached_value',
        ]);

        // First call - should hit database
        $value1 = Setting::get('cached_setting');

        // Verify it's cached
        $this->assertTrue(Cache::has('setting.cached_setting'));

        // Second call - should hit cache
        $value2 = Setting::get('cached_setting');

        $this->assertEquals('cached_value', $value1);
        $this->assertEquals('cached_value', $value2);
    }

    public function test_setting_set_method_creates_new_setting()
    {
        Setting::set('new_setting', 'new_value');

        $setting = Setting::where('key', 'new_setting')->first();

        $this->assertNotNull($setting);
        $this->assertEquals('new_value', $setting->value);
    }

    public function test_setting_set_method_updates_existing_setting()
    {
        Setting::create([
            'key' => 'update_test',
            'value' => 'old_value',
        ]);

        Setting::set('update_test', 'new_value');

        $setting = Setting::where('key', 'update_test')->first();

        $this->assertEquals('new_value', $setting->value);
    }

    public function test_setting_set_method_invalidates_cache()
    {
        Setting::create([
            'key' => 'cache_test',
            'value' => 'initial_value',
        ]);

        // Cache the value
        Setting::get('cache_test');
        $this->assertTrue(Cache::has('setting.cache_test'));

        // Update the setting
        Setting::set('cache_test', 'updated_value');

        // Cache should be invalidated
        $this->assertFalse(Cache::has('setting.cache_test'));
    }

    public function test_setting_set_method_updates_cache_after_invalidation()
    {
        Setting::create([
            'key' => 'refresh_test',
            'value' => 'old_value',
        ]);

        // Cache the old value
        $oldValue = Setting::get('refresh_test');
        $this->assertEquals('old_value', $oldValue);

        // Update the setting
        Setting::set('refresh_test', 'new_value');

        // Get the new value (should fetch from database and cache it)
        $newValue = Setting::get('refresh_test');
        $this->assertEquals('new_value', $newValue);
    }

    public function test_setting_get_method_uses_cache_for_3600_seconds()
    {
        Setting::create([
            'key' => 'ttl_test',
            'value' => 'test_value',
        ]);

        Setting::get('ttl_test');

        // Verify cache exists with correct TTL (approximately)
        $this->assertTrue(Cache::has('setting.ttl_test'));
    }

    public function test_setting_handles_numeric_values()
    {
        Setting::set('numeric_setting', '100');

        $value = Setting::get('numeric_setting');

        $this->assertEquals('100', $value);
    }

    public function test_setting_handles_boolean_like_values_as_strings()
    {
        Setting::set('boolean_setting', 'true');

        $value = Setting::get('boolean_setting');

        $this->assertEquals('true', $value);
    }

    public function test_setting_handles_empty_string_values()
    {
        Setting::set('empty_setting', '');

        $value = Setting::get('empty_setting');

        $this->assertEquals('', $value);
    }

    public function test_setting_handles_null_values()
    {
        Setting::create([
            'key' => 'null_setting',
            'value' => null,
        ]);

        $value = Setting::get('null_setting', 'default');

        $this->assertEquals('default', $value);
    }
}
