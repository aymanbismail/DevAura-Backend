<?php

namespace Database\Seeders;

use App\Models\Suggestion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SuggestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Suggestion::create([
            'name' => "User Test",
            'email' => "usertest@example.com",
            'subject' => "Test Subject Test",
            'suggestion' => "This is a sample suggestion number Test.",
            'status' => 'pending',
        ]);
    }
}
