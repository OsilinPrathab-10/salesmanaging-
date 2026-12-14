<?php

namespace Database\Seeders;

use App\Models\LeadStatus;
use App\Models\StageSlaConfig;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StageSlaConfigSeeder extends Seeder
{
    /**
     * Seed per-stage SLA defaults as defined in honeybee-crm-pipeline-spec.md (Section 6).
     *
     * Matched to lead_statuses by slug (case-insensitive).
     * Existing configs are updated (upsert); new ones are created.
     *
     * Run with:
     *   php artisan db:seed --class=StageSlaConfigSeeder
     */
    public function run(): void
    {
        $defaults = StageSlaConfig::specDefaults();

        $seeded  = 0;
        $skipped = 0;

        $this->command->info('Seeding stage SLA configurations from spec defaults...');

        foreach ($defaults as $slug => $values) {
            // Try exact slug match first, then try name-based match
            $status = LeadStatus::where('slug', $slug)
                ->orWhere('slug', str_replace('-', '_', $slug))
                ->whereNull('parent_id')
                ->first();

            if (! $status) {
                $this->command->warn("  ⚠  No parent lead_status found for slug: '{$slug}' — skipped.");
                $skipped++;
                continue;
            }

            StageSlaConfig::updateOrCreate(
                ['lead_status_id' => $status->id],
                [
                    'target_days'    => $values['target_days'],
                    'alert_days'     => $values['alert_days'],
                    'is_active'      => true,
                    'notify_manager' => false,
                ]
            );

            $this->command->line(sprintf(
                '  ✓  %-25s → target: %d day(s), alert: %d day(s)',
                $status->name . ' [' . $slug . ']',
                $values['target_days'],
                $values['alert_days']
            ));

            $seeded++;
        }

        $this->command->newLine();
        $this->command->info("Done. Seeded: {$seeded}, Skipped: {$skipped}");
        $this->command->warn('Note: Skipped statuses have no slug match. Add/update slugs in lead_statuses and re-run.');
    }
}
