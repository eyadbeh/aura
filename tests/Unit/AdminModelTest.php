<?php

namespace Tests\Unit;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_has_fillable_attributes()
    {
        $fillable = ['name', 'email', 'password'];
        $admin = new Admin();

        $this->assertEquals($fillable, $admin->getFillable());
    }

    public function test_it_hides_password_attribute()
    {
        $admin = new Admin();

        $this->assertContains('password', $admin->getHidden());
    }

    public function test_it_casts_created_at_to_datetime()
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $admin->created_at);
    }

    public function test_it_can_create_admin_with_valid_data()
    {
        $admin = Admin::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $this->assertDatabaseHas('admins', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $this->assertNotEquals('secret123', $admin->password);
    }
}
