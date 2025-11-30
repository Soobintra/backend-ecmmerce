<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed in order
        $this->call(\Database\Seeders\UnitSeeder::class);
        $this->call(\Database\Seeders\CategorySeeder::class);
        $this->call(\Database\Seeders\BrandSeeder::class);
        $this->call(\Database\Seeders\ProductSeeder::class);

        // Create admin user
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
                'role' => 'admin',
                'phone' => '1234567890',
            ]
        );

        // Create test customer
        User::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Test Customer',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
                'role' => 'customer',
                'phone' => '0987654321',
                'address' => 'Phnom Penh, Cambodia',
            ]
        );
    }
}
