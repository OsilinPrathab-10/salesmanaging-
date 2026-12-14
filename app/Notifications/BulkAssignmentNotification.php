<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BulkAssignmentNotification extends Notification
{
    use Queueable;

    protected $count;

    public function __construct(int $count)
    {
        $this->count = $count;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'LEAD_REASSIGNED_BULK',
            'title' => 'Bulk Reassignment',
            'body' => "{$this->count} leads have been reassigned to you by the admin.",
            'count' => $this->count,
        ];
    }
}
