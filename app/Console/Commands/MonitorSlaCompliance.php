<?php

namespace App\Console\Commands;

use App\Services\SlaMonitoringService;
use App\Services\SlaEscalationService;
use Illuminate\Console\Command;

class MonitorSlaCompliance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sla:monitor 
                            {--escalate : Also process escalations}
                            {--verbose : Show detailed output}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor SLA compliance for all active leads and record violations';

    protected SlaMonitoringService $monitoringService;
    protected SlaEscalationService $escalationService;

    /**
     * Create a new command instance.
     */
    public function __construct(SlaMonitoringService $monitoringService, SlaEscalationService $escalationService)
    {
        parent::__construct();
        $this->monitoringService = $monitoringService;
        $this->escalationService = $escalationService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting SLA compliance monitoring...');

        // Check all leads for violations
        $results = $this->monitoringService->checkAllLeads();

        $this->info("Checked {$results['total_checked']} leads");
        $this->info("Found {$results['violations_found']} violations");
        $this->info("Created {$results['violations_created']} new violation records");

        // Process escalations if flag is set
        if ($this->option('escalate')) {
            $this->info('Processing escalations...');
            $escalationResults = $this->escalationService->processEscalations();
            
            $this->info("Escalation candidates: {$escalationResults['total_candidates']}");
            $this->info("Successfully escalated: {$escalationResults['escalated']}");
            
            if ($escalationResults['failed'] > 0) {
                $this->warn("Failed escalations: {$escalationResults['failed']}");
            }
        }

        // Show detailed stats if verbose
        if ($this->option('verbose')) {
            $stats = $this->monitoringService->getDashboardStats();
            
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Compliance Rate', $stats['compliance_rate'] . '%'],
                    ['Total Violations', $stats['total_violations']],
                    ['Open Violations', $stats['open_violations']],
                    ['Escalated Violations', $stats['escalated_violations']],
                    ['Resolved Violations', $stats['resolved_violations']],
                    ['Leads at Risk', $stats['leads_at_risk_count']],
                ]
            );
        }

        $this->info('SLA monitoring completed successfully!');
        
        return Command::SUCCESS;
    }
}
