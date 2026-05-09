<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::updateOrCreate(
            ['email' => 'admin@aura.com'],
            [
                'name' => 'AURA Admin',
                'email' => 'admin@aura.com',
                'password' => Hash::make('password', ['rounds' => 12]),
            ]
        );
    }
}
