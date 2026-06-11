<?php

namespace Database\Seeders;

use App\Models\WebsiteUser;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TestUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WebsiteUser::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('TestPassword!1'),
            'status' => 'active',
            'provider' => 'email',
        ]);
    }
}
