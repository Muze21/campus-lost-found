<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Report;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create or update Admin User
        $admin = User::where('email', 'admin@example.com')->first();
        if (!$admin) {
            $admin = User::create([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'password' => 'Password123',
                'is_admin' => true,
            ]);
        } else {
            $admin->update([
                'password' => 'Password123',
                'is_admin' => true,
            ]);
        }

        // 2. Create or update Regular User
        $user = User::where('email', 'user@example.com')->first();
        if (!$user) {
            $user = User::create([
                'name' => 'John Doe',
                'email' => 'user@example.com',
                'password' => 'Password123',
                'is_admin' => false,
            ]);
        } else {
            $user->update([
                'password' => 'Password123',
                'is_admin' => false,
            ]);
        }

        // 3. Create Sample Reports
        if (Report::count() === 0) {
            Report::create([
                'user_id' => $user->id,
                'type' => Report::TYPE_LOST,
                'title' => 'Black Leather Wallet',
                'description' => 'Lost my black leather wallet containing student ID card and driver license near the Central Library.',
                'category' => 'accessories',
                'location' => 'Central Library 1st Floor',
                'date_occurred' => now()->subDays(2)->format('Y-m-d'),
                'status' => Report::STATUS_OPEN,
            ]);

            Report::create([
                'user_id' => $admin->id,
                'type' => Report::TYPE_FOUND,
                'title' => 'Silver Apple Watch Series 8',
                'description' => 'Found a silver Apple Watch with sport band at the Student Center cafeteria table.',
                'category' => 'electronics',
                'location' => 'Student Center Cafeteria',
                'date_occurred' => now()->subDay()->format('Y-m-d'),
                'status' => Report::STATUS_OPEN,
            ]);
        }
    }
}
