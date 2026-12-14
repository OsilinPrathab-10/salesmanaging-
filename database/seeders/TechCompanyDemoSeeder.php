<?php

namespace Database\Seeders;

use App\Models\LeadStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Role;

class TechCompanyDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('Demo records can only be seeded in a local environment.');
        }

        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        DB::transaction(function () use ($admin): void {
            foreach (['Manager', 'Team Lead', 'Sales Executive', 'Digital Marketing'] as $role) {
                Role::findOrCreate($role, 'web');
            }

            if (LeadStatus::query()->doesntExist()) {
                $this->call(LeadStatusSeeder::class);
            }

            $statuses = LeadStatus::pluck('id', 'slug');
            $product = Product::firstOrCreate(
                ['name' => 'Demo • Sales Workspace'],
                ['description' => 'Sample sales subscription', 'is_active' => true, 'display_order' => 1],
            );
            $created = now();
            $campaigns = [
                'manual' => 'Demo • Partner referrals',
                'google' => 'Demo • Search enquiries',
                'instagram' => 'Demo • Social enquiries',
            ];
            $campaignIds = [];

            foreach ($campaigns as $platform => $name) {
                DB::table('campaigns')->updateOrInsert(
                    ['name' => $name],
                    ['platform' => $platform, 'status' => 'active', 'product_id' => $product->id, 'created_at' => $created, 'updated_at' => $created],
                );
                $campaignIds[$platform] = DB::table('campaigns')->where('name', $name)->value('id');
            }

            $names = [
                'Avery Morgan', 'Jordan Ellis', 'Morgan Shaw', 'Sam Carter', 'Taylor Quinn', 'Riley Bennett',
                'Cameron Brooks', 'Drew Hayes', 'Casey Reed', 'Jamie Rowan', 'Robin Bell', 'Skyler Lane',
                'Alex Blake', 'Kendall Wells', 'Charlie Sutton', 'Finley Parker', 'Reese Cole', 'Ari Harper',
            ];
            $stages = ['new', 'follow-up', 'interested', 'converted', 'new', 'mark-as-lost'];
            $platforms = array_keys($campaignIds);
            $daysAgo = [0, 0, 1, 2, 2, 2, 3, 5, 5, 6, 7, 7, 7, 7, 8, 9, 10, 12];

            foreach ($names as $index => $name) {
                $key = ['email' => 'demo-lead-'.($index + 1).'@example.invalid'];
                $stage = $stages[$index % count($stages)];
                $platform = $platforms[($index + intdiv($index, 4)) % count($platforms)];
                $when = $created->copy()->subDays($daysAgo[$index]);
                $phone = sprintf('+120255501%02d', $index);

                DB::table('leads')->updateOrInsert($key, [
                    'full_name' => $name,
                    'phone' => $phone,
                    'priority' => ['low', 'medium', 'high'][$index % 3],
                    'assigned_to' => $index % 5 === 4 ? null : $admin->id,
                    'lead_status_id' => $statuses[$stage] ?? $statuses['new'],
                    'product_id' => $product->id,
                    'campaign_id' => $campaignIds[$platform],
                    'campaign_name' => $campaigns[$platform],
                    'source_platform' => $platform,
                    'description' => 'Fictional demo contact for local testing.',
                    'city' => ['Chennai', 'Coimbatore', 'Bengaluru'][$index % 3],
                    'created_at' => $when,
                    'updated_at' => $when,
                ]);
                $leadId = DB::table('leads')->where($key)->value('id');

                if ($index < 9) {
                    DB::table('call_logs')->updateOrInsert(
                        ['lead_id' => $leadId, 'user_id' => $admin->id, 'call_source' => 'manual'],
                        ['call_type' => 'outgoing', 'status' => 'answered', 'duration' => 82 + 24 * $index,
                            'called_at' => $when, 'created_at' => $when, 'updated_at' => $when],
                    );
                }

                if ($stage === 'follow-up') {
                    DB::table('follow_ups')->updateOrInsert(
                        ['lead_id' => $leadId, 'user_id' => $admin->id, 'notes' => 'Demo follow-up'],
                        ['follow_up_type' => 'call', 'status' => 'pending', 'scheduled_at' => $created->copy()->addDays(1 + intdiv($index, 6)),
                            'created_at' => $when, 'updated_at' => $when],
                    );
                }

                if ($stage === 'converted') {
                    DB::table('customers')->updateOrInsert(
                        ['lead_id' => $leadId],
                        ['name' => $name, 'phone' => $phone, 'product_id' => $product->id, 'assigned_to' => $admin->id,
                            'email' => $key['email'], 'total_amount' => 12500, 'paid_amount' => 12500,
                            'created_at' => $when, 'updated_at' => $when],
                    );
                    DB::table('conversions')->updateOrInsert(
                        ['lead_id' => $leadId],
                        ['customer_id' => DB::table('customers')->where('lead_id', $leadId)->value('id'),
                            'converted_by' => $admin->id, 'product_name' => $product->name, 'amount' => 12500,
                            'currency' => 'INR', 'payment_status' => 'completed', 'conversion_date' => $when->toDateString(),
                            'created_at' => $when, 'updated_at' => $when],
                    );
                }
            }

            foreach ($campaignIds as $campaignId) {
                $leads = DB::table('leads')->where('campaign_id', $campaignId);
                DB::table('campaigns')->where('id', $campaignId)->update([
                    'total_leads' => (clone $leads)->count(),
                    'total_conversions' => $leads->where('lead_status_id', $statuses['converted'])->count(),
                ]);
            }

            DB::table('app_settings')->whereIn('app_name', ['Lead Management', 'Sales Project'])->update(['app_name' => config('app.name')]);
        });

        Cache::forget('lead_status_ids_by_slug');
    }
}
