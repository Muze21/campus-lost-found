<?php

namespace Database\Seeders;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create or update Admin / Staff Account
        $admin = User::where('email', 'admin@example.com')->first();
        if (!$admin) {
            $admin = User::create([
                'name' => 'Admin Lost & Found',
                'email' => 'admin@example.com',
                'password' => 'Password123',
                'is_admin' => true,
            ]);
        } else {
            $admin->update([
                'name' => 'Admin Lost & Found',
                'password' => 'Password123',
                'is_admin' => true,
            ]);
        }

        // 2. Create Sample Reports if empty
        if (Report::count() === 0) {
            Report::create([
                'user_id' => null,
                'is_anonymous' => true,
                'type' => Report::TYPE_LOST,
                'title' => 'Black Leather Wallet',
                'description' => 'Lost my black leather wallet containing student ID card and driver license near the Central Library.',
                'category' => 'accessories',
                'location' => 'Central Library 1st Floor',
                'contact_phone' => '081234567890',
                'date_occurred' => now()->subDays(2)->format('Y-m-d'),
                'status' => Report::STATUS_OPEN,
                'expires_at' => now()->addDays(30),
            ]);

            Report::create([
                'user_id' => $admin->id,
                'is_anonymous' => false,
                'type' => Report::TYPE_FOUND,
                'title' => 'Silver Apple Watch Series 8',
                'description' => 'Found a silver Apple Watch with sport band at the Student Center cafeteria table.',
                'category' => 'electronics',
                'location' => 'Student Center Cafeteria',
                'contact_phone' => '081987654321',
                'date_occurred' => now()->subDay()->format('Y-m-d'),
                'status' => Report::STATUS_OPEN,
            ]);
        }
    }
}
