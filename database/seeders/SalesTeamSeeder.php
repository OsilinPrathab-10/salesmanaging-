<?php

namespace Database\Seeders;

use App\Models\SalesTeam;
use App\Models\TeamMember;
use App\Models\SalesTarget;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class SalesTeamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get users with different roles
        $manager = User::role('Manager')->first();
        $salesUsers = User::role('Sales Executive')->where('is_active', true)->take(3)->get();

        if (!$manager || $salesUsers->count() < 2) {
            $this->command->warn('Not enough users found. Please run UserSeeder first.');
            return;
        }

        // Create Team 1: Alpha Team
        $alphaTeam = SalesTeam::create([
            'name' => 'Alpha Team',
            'description' => 'Primary sales team focusing on high-value leads',
            'team_lead_id' => $manager->id,
            'created_by' => $manager->id,
            'is_active' => true,
        ]);

        // Add members to Alpha Team
        foreach ($salesUsers->take(2) as $index => $user) {
            TeamMember::create([
                'team_id' => $alphaTeam->id,
                'user_id' => $user->id,
                'role' => $index === 0 ? 'lead' : 'member',
                'joined_date' => now()->subDays(30),
                'is_active' => true,
            ]);
        }

        // Create Team 2: Beta Team
        $betaTeam = SalesTeam::create([
            'name' => 'Beta Team',
            'description' => 'Secondary sales team for regional expansion',
            'team_lead_id' => $salesUsers->first()->id,
            'created_by' => $manager->id,
            'is_active' => true,
        ]);

        // Add members to Beta Team
        if ($salesUsers->count() > 2) {
            TeamMember::create([
                'team_id' => $betaTeam->id,
                'user_id' => $salesUsers->get(2)->id,
                'role' => 'member',
                'joined_date' => now()->subDays(15),
                'is_active' => true,
            ]);
        }

        // Create Monthly Target for Alpha Team
        SalesTarget::create([
            'team_id' => $alphaTeam->id,
            'user_id' => null,
            'target_type' => 'team',
            'period_type' => 'monthly',
            'start_date' => Carbon::now()->startOfMonth(),
            'end_date' => Carbon::now()->endOfMonth(),
            'target_leads' => 100,
            'target_conversions' => 25,
            'target_revenue' => 50000.00,
            'achieved_leads' => 45,
            'achieved_conversions' => 12,
            'achieved_revenue' => 24000.00,
            'created_by' => $manager->id,
        ]);

        // Create Quarterly Target for Beta Team
        SalesTarget::create([
            'team_id' => $betaTeam->id,
            'user_id' => null,
            'target_type' => 'team',
            'period_type' => 'quarterly',
            'start_date' => Carbon::now()->startOfQuarter(),
            'end_date' => Carbon::now()->endOfQuarter(),
            'target_leads' => 250,
            'target_conversions' => 50,
            'target_revenue' => 100000.00,
            'achieved_leads' => 120,
            'achieved_conversions' => 28,
            'achieved_revenue' => 56000.00,
            'created_by' => $manager->id,
        ]);

        // Create Individual Target for first sales user
        if ($salesUsers->count() > 0) {
            SalesTarget::create([
                'team_id' => null,
                'user_id' => $salesUsers->first()->id,
                'target_type' => 'individual',
                'period_type' => 'monthly',
                'start_date' => Carbon::now()->startOfMonth(),
                'end_date' => Carbon::now()->endOfMonth(),
                'target_leads' => 50,
                'target_conversions' => 15,
                'target_revenue' => 30000.00,
                'achieved_leads' => 32,
                'achieved_conversions' => 9,
                'achieved_revenue' => 18000.00,
                'created_by' => $manager->id,
            ]);
        }

        $this->command->info('Sales teams and targets created successfully!');
        $this->command->info('');
        $this->command->info('=== Teams Created ===');
        $this->command->info('Alpha Team: ' . $alphaTeam->members->count() . ' members');
        $this->command->info('Beta Team: ' . $betaTeam->members->count() . ' members');
    }
}

