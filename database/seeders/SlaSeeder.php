<?php

namespace Database\Seeders;

use App\Models\SlaConfiguration;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Seeder;

class SlaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first campaign if exists
        $campaign = Campaign::first();
        $manager = User::role('Manager')->first();

        // Create default SLA configuration
        SlaConfiguration::create([
            'campaign_id' => null, // Default for all campaigns
            'first_contact_hours' => 2,
            'follow_up_hours' => 24,
            'max_follow_ups' => 5,
            'escalation_enabled' => true,
            'escalation_after_hours' => 48,
            'escalate_to_user_id' => $manager?->id,
            'notify_manager' => true,
            'notify_admin' => false,
        ]);

        // Create campaign-specific SLA if campaign exists
        if ($campaign) {
            SlaConfiguration::create([
                'campaign_id' => $campaign->id,
                'first_contact_hours' => 1,
                'follow_up_hours' => 12,
                'max_follow_ups' => 7,
                'escalation_enabled' => true,
                'escalation_after_hours' => 24,
                'escalate_to_user_id' => $manager?->id,
                'notify_manager' => true,
                'notify_admin' => true,
            ]);
        }

        $this->command->info('SLA configurations seeded successfully!');
    }
}
