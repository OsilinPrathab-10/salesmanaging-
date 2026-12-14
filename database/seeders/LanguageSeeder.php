<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $languages = [
            ['name' => 'English', 'code' => 'en', 'is_active' => true, 'display_order' => 1],
            ['name' => 'Hindi', 'code' => 'hi', 'is_active' => true, 'display_order' => 2],
            ['name' => 'Marathi', 'code' => 'mr', 'is_active' => true, 'display_order' => 3],
            ['name' => 'Tamil', 'code' => 'ta', 'is_active' => true, 'display_order' => 4],
            ['name' => 'Telugu', 'code' => 'te', 'is_active' => true, 'display_order' => 5],
            ['name' => 'Kannada', 'code' => 'kn', 'is_active' => true, 'display_order' => 6],
            ['name' => 'Bengali', 'code' => 'bn', 'is_active' => true, 'display_order' => 7],
            ['name' => 'Gujarati', 'code' => 'gu', 'is_active' => true, 'display_order' => 8],
            ['name' => 'Malayalam', 'code' => 'ml', 'is_active' => true, 'display_order' => 9],
            ['name' => 'Punjabi', 'code' => 'pa', 'is_active' => true, 'display_order' => 10],
        ];

        foreach ($languages as $language) {
            Language::updateOrCreate(
                ['code' => $language['code']],
                $language
            );
        }

        $this->command->info('Languages seeded successfully!');
        $this->command->info('Total languages: ' . count($languages));
    }
}
