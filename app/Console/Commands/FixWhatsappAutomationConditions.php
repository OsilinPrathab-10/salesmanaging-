<?php

namespace App\Console\Commands;

use App\Models\WhatsappAutomation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixWhatsappAutomationConditions extends Command
{
    protected $signature = 'whatsapp:fix-conditions';

    protected $description = 'Fix broken WhatsApp automation conditions and enable the 3 core templates';

    public function handle(): int
    {
        $this->info('Fixing WhatsApp automation conditions...');
        $this->newLine();

        // ── 1. welcome_message_lead ───────────────────────────────────────────
        // Problem: was disabled AND had source_platform condition that excluded
        //          Facebook / Google / Manual leads.
        // Fix   : enable + remove condition so it fires for ALL platforms.
        $rows = DB::table('whatsapp_automations')
            ->where('template_name', 'welcome_message_lead')
            ->update([
                'is_active' => true,
                'conditions' => null,   // no restriction — send for any lead
                'delay_minutes' => 0,      // immediate on creation
                'updated_at' => now(),
            ]);

        $this->line("  welcome_message_lead        → " . ($rows ? '✅ Fixed' : '⚠️  Row not found'));

        // ── 2. lead_followup_notification ─────────────────────────────────────
        // Problem: was disabled.
        // Fix   : enable (scheduler runs every minute and sends 30 min before).
        $rows = DB::table('whatsapp_automations')
            ->where('template_name', 'lead_followup_notification')
            ->update([
                'is_active' => true,
                'conditions' => null,   // no restriction
                'delay_minutes' => 0,
                'updated_at' => now(),
            ]);

        $this->line("  lead_followup_notification  → " . ($rows ? '✅ Fixed' : '⚠️  Row not found'));

        // ── 3. lead_interested_update ─────────────────────────────────────────
        // Problem: was disabled AND condition stored status NAME strings
        //          ('Qualified', 'Interested') but code passed status ID (integer).
        //          Fixed in code: sendStatusChangeNotification() now passes
        //          'new_status' => $status->name  (the text name).
        //          So the condition below matches in_array($statusName, ['Interested', ...]).
        $rows = DB::table('whatsapp_automations')
            ->where('template_name', 'lead_interested_update')
            ->update([
                'is_active' => true,
                // Match against the status NAME string (e.g. "Interested", "Qualified")
                // To send for ALL status changes, set conditions to null instead.
                'conditions' => json_encode([
                    'new_status' => ['Interested', 'Qualified', 'Follow-up', 'Follow Up', 'interested', 'qualified'],
                ]),
                'updated_at' => now(),
            ]);

        $this->line("  lead_interested_update      → " . ($rows ? '✅ Fixed' : '⚠️  Row not found'));

        // ── Show current state ────────────────────────────────────────────────
        $this->newLine();
        $this->info('Current whatsapp_automations state:');
        $this->newLine();

        $automations = WhatsappAutomation::orderBy('trigger_event')->get();

        $headers = ['ID', 'Name', 'Template', 'Event', 'Active', 'Conditions'];
        $rows = $automations->map(fn($a) => [
            $a->id,
            $a->name,
            $a->template_name,
            $a->trigger_event,
            $a->is_active ? '✅ YES' : '❌ NO',
            $a->conditions ? json_encode($a->conditions) : '(none)',
        ])->toArray();

        $this->table($headers, $rows);

        $this->newLine();
        $this->info('Done. Check storage/logs/laravel.log for [WhatsApp] entries when events are triggered.');
        $this->line('Log path: ' . storage_path('logs/laravel.log'));

        return Command::SUCCESS;
    }
}
