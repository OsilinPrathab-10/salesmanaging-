<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CleanupOldNotifications implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Delete notifications older than 30 days
        $thirtyDaysAgo = now()->subDays(30);

        $deletedCount = \DB::table('notifications')
            ->where('created_at', '<', $thirtyDaysAgo)
            ->delete();

        \Log::info('Cleaned up old notifications', [
            'deleted_count' => $deletedCount,
            'cutoff_date' => $thirtyDaysAgo->format('Y-m-d H:i:s'),
        ]);
    }
}
