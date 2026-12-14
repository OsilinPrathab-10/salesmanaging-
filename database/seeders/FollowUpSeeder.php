<?php

namespace Database\Seeders;

use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class FollowUpSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all users and leads
        $users = User::all();
        $leads = Lead::all();

        if ($users->isEmpty() || $leads->isEmpty()) {
            $this->command->warn('No users or leads found. Please run UserSeeder and LeadSeeder first.');
            return;
        }

        $followUpTypes = ['call', 'whatsapp', 'email', 'meeting'];
        $statuses = ['pending', 'completed', 'cancelled'];
        $now = Carbon::now();

        $followUps = [];

        // 1. Create upcoming reminders (within next 5 minutes) - for testing reminder API
        foreach ($users->take(3) as $user) {
            for ($i = 1; $i <= 3; $i++) {
                $followUps[] = [
                    'lead_id' => $leads->random()->id,
                    'user_id' => $user->id,
                    'follow_up_type' => $followUpTypes[array_rand($followUpTypes)],
                    'scheduled_at' => $now->copy()->addMinutes(rand(1, 4)),
                    'status' => 'pending',
                    'notes' => 'Urgent follow-up - scheduled within next 5 minutes',
                    'outcome' => null,
                    'completed_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // 2. Create today's pending follow-ups (later today)
        foreach ($users as $user) {
            for ($i = 1; $i <= 5; $i++) {
                $followUps[] = [
                    'lead_id' => $leads->random()->id,
                    'user_id' => $user->id,
                    'follow_up_type' => $followUpTypes[array_rand($followUpTypes)],
                    'scheduled_at' => $now->copy()->addHours(rand(1, 8)),
                    'status' => 'pending',
                    'notes' => 'Follow-up scheduled for later today',
                    'outcome' => null,
                    'completed_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // 3. Create completed follow-ups from today
        foreach ($users as $user) {
            for ($i = 1; $i <= 3; $i++) {
                $completedAt = $now->copy()->subHours(rand(1, 6));
                $followUps[] = [
                    'lead_id' => $leads->random()->id,
                    'user_id' => $user->id,
                    'follow_up_type' => $followUpTypes[array_rand($followUpTypes)],
                    'scheduled_at' => $completedAt->copy()->subMinutes(30),
                    'status' => 'completed',
                    'notes' => 'Completed follow-up from earlier today',
                    'outcome' => 'Successfully contacted customer. ' . fake()->sentence(),
                    'completed_at' => $completedAt,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // 4. Create past pending follow-ups (overdue)
        foreach ($users->take(2) as $user) {
            for ($i = 1; $i <= 4; $i++) {
                $followUps[] = [
                    'lead_id' => $leads->random()->id,
                    'user_id' => $user->id,
                    'follow_up_type' => $followUpTypes[array_rand($followUpTypes)],
                    'scheduled_at' => $now->copy()->subDays(rand(1, 7)),
                    'status' => 'pending',
                    'notes' => 'Overdue follow-up - needs attention',
                    'outcome' => null,
                    'completed_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // 5. Create future follow-ups (next week)
        foreach ($users as $user) {
            for ($i = 1; $i <= 5; $i++) {
                $followUps[] = [
                    'lead_id' => $leads->random()->id,
                    'user_id' => $user->id,
                    'follow_up_type' => $followUpTypes[array_rand($followUpTypes)],
                    'scheduled_at' => $now->copy()->addDays(rand(1, 14)),
                    'status' => 'pending',
                    'notes' => 'Future follow-up scheduled for next week',
                    'outcome' => null,
                    'completed_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // 6. Create cancelled follow-ups
        foreach ($users->take(2) as $user) {
            for ($i = 1; $i <= 2; $i++) {
                $followUps[] = [
                    'lead_id' => $leads->random()->id,
                    'user_id' => $user->id,
                    'follow_up_type' => $followUpTypes[array_rand($followUpTypes)],
                    'scheduled_at' => $now->copy()->addDays(rand(1, 5)),
                    'status' => 'cancelled',
                    'notes' => 'Follow-up cancelled due to customer request',
                    'outcome' => 'Customer requested no further contact',
                    'completed_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // 7. Create past completed follow-ups
        foreach ($users as $user) {
            for ($i = 1; $i <= 5; $i++) {
                $scheduledAt = $now->copy()->subDays(rand(7, 30));
                $completedAt = $scheduledAt->copy()->addMinutes(rand(0, 120));
                
                $followUps[] = [
                    'lead_id' => $leads->random()->id,
                    'user_id' => $user->id,
                    'follow_up_type' => $followUpTypes[array_rand($followUpTypes)],
                    'scheduled_at' => $scheduledAt,
                    'status' => 'completed',
                    'notes' => 'Historical follow-up from past weeks',
                    'outcome' => fake()->randomElement([
                        'Customer interested, scheduled demo',
                        'Not interested at this time',
                        'Requested more information via email',
                        'Ready to proceed with purchase',
                        'Will follow up next month',
                    ]),
                    'completed_at' => $completedAt,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insert all follow-ups
        FollowUp::insert($followUps);

        $this->command->info('Follow-ups seeded successfully!');
        $this->command->info('Total follow-ups created: ' . count($followUps));
        $this->command->info('- Upcoming reminders (within 5 min): ' . (count($users->take(3)) * 3));
        $this->command->info('- Today\'s pending: ' . (count($users) * 5));
        $this->command->info('- Completed today: ' . (count($users) * 3));
        $this->command->info('- Overdue: ' . (count($users->take(2)) * 4));
        $this->command->info('- Future: ' . (count($users) * 5));
        $this->command->info('- Cancelled: ' . (count($users->take(2)) * 2));
        $this->command->info('- Past completed: ' . (count($users) * 5));
    }
}
