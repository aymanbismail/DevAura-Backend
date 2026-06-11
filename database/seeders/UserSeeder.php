<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ---------------------------------------------------------------
        // PORTFOLIO NOTE: Replace these placeholder credentials with your
        // own admin credentials before running in any environment.
        // Never commit real credentials to version control.
        // ---------------------------------------------------------------
        User::create([
            'name' => env('ADMIN_SEED_NAME', 'Admin User'),
            'email' => env('ADMIN_SEED_EMAIL', 'admin@example.com'),
            'password' => Hash::make(env('ADMIN_SEED_PASSWORD', 'ChangeMe!2024'))
        ]);
    }
}
