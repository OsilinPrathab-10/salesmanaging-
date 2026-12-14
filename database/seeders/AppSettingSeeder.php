<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\AppSetting::updateOrCreate(['id' => 1], [
            'app_name' => config('app.name'),
            'primary_color' => '#3498db',
            'secondary_color' => '#2ecc71',
            'accent_color' => '#e74c3c',
            'background_color' => '#ffffff',
            'surface_color' => '#f8f9fa',
            'text_primary_color' => '#212529',
            'text_secondary_color' => '#6c757d',
            'success_color' => '#28a745',
            'warning_color' => '#ffc107',
            'error_color' => '#dc3545',
            'info_color' => '#17a2b8',
            'font_family' => 'Roboto',
            'dark_mode_enabled' => false,
        ]);
    }
}
