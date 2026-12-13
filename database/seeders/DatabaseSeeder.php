<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@sibloomy.com'],
            [
                'name' => 'SIBLOOMY Admin',
                'password' => Hash::make('adminsibloomy321'),
                'email_verified_at' => now(),
            ],
        );

        $admin->is_admin = true;
        $admin->save();
    }
}
