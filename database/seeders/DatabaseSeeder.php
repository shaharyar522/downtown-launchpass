<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(TimeSlotSeeder::class);

        // No hard-coded credentials: an admin is only seeded when ADMIN_EMAIL and
        // ADMIN_PASSWORD are provided in the environment. Otherwise run:
        //   php artisan admin:create
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password && ! Admin::where('email', $email)->exists()) {
            Admin::create(['name' => env('ADMIN_NAME', 'Administrator'), 'email' => $email, 'password' => $password]);
            $this->command?->info("Admin {$email} created from environment variables.");
        }
    }
}
