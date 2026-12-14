<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class LeadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get sales users to assign leads
        $salesUsers = User::role(['Sales Executive', 'Manager'])
            ->where('is_active', true)
            ->pluck('id')
            ->toArray();

        if (empty($salesUsers)) {
            $this->command->warn('No sales users found. Please run UserSeeder first.');
            return;
        }

        // Sample Indian names
        $firstNames = ['Rajesh', 'Priya', 'Amit', 'Sneha', 'Vikram', 'Anjali', 'Arjun', 'Kavya', 'Rahul', 'Divya', 
                       'Karthik', 'Meera', 'Sanjay', 'Pooja', 'Arun', 'Lakshmi', 'Suresh', 'Nisha', 'Ravi', 'Deepa'];
        $lastNames = ['Kumar', 'Sharma', 'Patel', 'Singh', 'Reddy', 'Iyer', 'Nair', 'Gupta', 'Verma', 'Rao'];

        // Sample cities
        $cities = [
            ['city' => 'Mumbai', 'state' => 'Maharashtra'],
            ['city' => 'Delhi', 'state' => 'Delhi'],
            ['city' => 'Bangalore', 'state' => 'Karnataka'],
            ['city' => 'Chennai', 'state' => 'Tamil Nadu'],
            ['city' => 'Hyderabad', 'state' => 'Telangana'],
            ['city' => 'Pune', 'state' => 'Maharashtra'],
            ['city' => 'Kolkata', 'state' => 'West Bengal'],
            ['city' => 'Ahmedabad', 'state' => 'Gujarat'],
        ];

        $sourcePlatforms = ['facebook', 'instagram', 'google', 'whatsapp', 'landing_page', 'manual'];
        $priorities = ['low', 'medium', 'high'];
        $products = ['Premium Plan', 'Basic Plan', 'Enterprise Solution', 'Starter Package', 'Pro Package'];

        $leads = [];

        // Create 100 sample leads
        for ($i = 0; $i < 100; $i++) {
            $firstName = $firstNames[array_rand($firstNames)];
            $lastName = $lastNames[array_rand($lastNames)];
            $fullName = $firstName . ' ' . $lastName;
            
            $location = $cities[array_rand($cities)];
            $sourcePlatform = $sourcePlatforms[array_rand($sourcePlatforms)];
            
            // Create more new leads than other stages (IDs: 1=New, 2=Contacted, 3=Qualified, 4=Converted, 5=Lost)
            if ($i < 40) {
                $statusId = 1;
            } elseif ($i < 60) {
                $statusId = 2;
            } elseif ($i < 75) {
                $statusId = 3;
            } elseif ($i < 85) {
                $statusId = 4;
            } else {
                $statusId = 5;
            }

            // Random date in last 60 days
            $createdAt = Carbon::now()->subDays(rand(0, 60));

            // Assign to user (80% assigned, 20% unassigned)
            $assignedTo = rand(1, 100) <= 80 ? $salesUsers[array_rand($salesUsers)] : null;

            $leads[] = [
                'full_name' => $fullName,
                'phone' => '+91' . rand(7000000000, 9999999999),
                'email' => strtolower($firstName . '.' . $lastName . rand(1, 999) . '@example.com'),
                'source_platform' => $sourcePlatform,
                'campaign_name' => $sourcePlatform === 'manual' ? null : 'Campaign ' . rand(1, 5),
                'ad_name' => $sourcePlatform === 'manual' ? null : 'Ad Set ' . rand(1, 10),
                'utm_source' => $sourcePlatform,
                'utm_campaign' => $sourcePlatform === 'manual' ? null : 'utm_campaign_' . rand(1, 5),
                'utm_medium' => $sourcePlatform === 'manual' ? null : 'cpc',
                'lead_status_id' => $statusId,
                'assigned_to' => $assignedTo,
                'priority' => $priorities[array_rand($priorities)],
                'location' => $location['city'],
                'city' => $location['city'],
                'state' => $location['state'],
                'country' => 'India',
                'interested_product' => $products[array_rand($products)],
                'notes' => rand(1, 100) > 70 ? 'Interested in ' . $products[array_rand($products)] : null,
                'device_type' => rand(1, 100) > 50 ? 'mobile' : 'desktop',
                'ip_address' => rand(1, 255) . '.' . rand(1, 255) . '.' . rand(1, 255) . '.' . rand(1, 255),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        // Create some overdue leads (created more than 2 days ago, still new, no assignment)
        for ($i = 0; $i < 15; $i++) {
            $firstName = $firstNames[array_rand($firstNames)];
            $lastName = $lastNames[array_rand($lastNames)];
            $fullName = $firstName . ' ' . $lastName;
            $location = $cities[array_rand($cities)];
            $sourcePlatform = $sourcePlatforms[array_rand($sourcePlatforms)];

            $createdAt = Carbon::now()->subDays(rand(3, 10)); // 3-10 days old

            $leads[] = [
                'full_name' => $fullName,
                'phone' => '+91' . rand(7000000000, 9999999999),
                'email' => strtolower($firstName . '.' . $lastName . rand(1, 999) . '@example.com'),
                'source_platform' => $sourcePlatform,
                'campaign_name' => $sourcePlatform === 'manual' ? null : 'Campaign ' . rand(1, 5),
                'ad_name' => $sourcePlatform === 'manual' ? null : 'Ad Set ' . rand(1, 10),
                'utm_source' => $sourcePlatform,
                'utm_campaign' => $sourcePlatform === 'manual' ? null : 'utm_campaign_' . rand(1, 5),
                'utm_medium' => $sourcePlatform === 'manual' ? null : 'cpc',
                'lead_status_id' => 1, // Overdue leads are still new
                'assigned_to' => null, // Unassigned
                'priority' => 'high',
                'location' => $location['city'],
                'city' => $location['city'],
                'state' => $location['state'],
                'country' => 'India',
                'interested_product' => $products[array_rand($products)],
                'notes' => 'Urgent follow-up required',
                'device_type' => rand(1, 100) > 50 ? 'mobile' : 'desktop',
                'ip_address' => rand(1, 255) . '.' . rand(1, 255) . '.' . rand(1, 255) . '.' . rand(1, 255),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        // Insert all leads
        Lead::insert($leads);

        $this->command->info('Leads created successfully!');
        $this->command->info('');
        $this->command->info('=== Lead Statistics ===');
        $this->command->info('Total Leads: ' . count($leads));
        $this->command->info('New: ' . Lead::where('lead_status_id', 1)->count());
        $this->command->info('Contacted: ' . Lead::where('lead_status_id', 2)->count());
        $this->command->info('Qualified: ' . Lead::where('lead_status_id', 3)->count());
        $this->command->info('Converted: ' . Lead::where('lead_status_id', 4)->count());
        $this->command->info('Lost: ' . Lead::where('lead_status_id', 5)->count());
        $this->command->info('Unassigned: ' . Lead::whereNull('assigned_to')->count());
        $this->command->info('Overdue: ' . Lead::overdue()->count());
    }
}

