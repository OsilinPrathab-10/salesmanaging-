<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'Loan Management System',
                'description' => 'End-to-end system to manage loans, customers, EMIs, and collections',
                'is_active' => true,
                'display_order' => 1
            ],
            [
                'name' => 'EsyCash',
                'description' => 'Quick cash and short-term lending solution',
                'is_active' => true,
                'display_order' => 2
            ],
            [
                'name' => 'SLIP',
                'description' => 'Salary-linked instant payment or loan processing system',
                'is_active' => true,
                'display_order' => 3
            ],
            [
                'name' => 'Packers & Movers',
                'description' => 'Service management system for relocation and logistics businesses',
                'is_active' => true,
                'display_order' => 4
            ],
            [
                'name' => 'Taxi Driver',
                'description' => 'Driver onboarding, trip, and payout management system',
                'is_active' => true,
                'display_order' => 5
            ],
            [
                'name' => 'E-commerce',
                'description' => 'Online store and order management platform',
                'is_active' => true,
                'display_order' => 6
            ],
            [
                'name' => 'Agent',
                'description' => 'Agent onboarding and commission management system',
                'is_active' => true,
                'display_order' => 7
            ],
        ];


        foreach ($products as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                $product
            );
        }

        $this->command->info('Products seeded successfully!');
        $this->command->info('Total products: ' . count($products));
    }
}
