<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Lead;

class LeadAssignmentNotification extends Notification
{
    use Queueable;

    protected $lead;
    protected $type;

    /**
     * Create a new notification instance.
     *
     * @param Lead $lead
     * @param string $type 'ASSIGNED' or 'REASSIGNED'
     */
    public function __construct(Lead $lead, string $type = 'ASSIGNED')
    {
        $this->lead = $lead;
        $this->type = $type;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type === 'REASSIGNED' ? 'LEAD_REASSIGNED' : 'LEAD_ASSIGNED',
            'title' => $this->type === 'REASSIGNED' ? 'Lead Reassigned' : 'New Lead Assigned',
            'body' => $this->type === 'REASSIGNED'
                ? "Lead {$this->lead->full_name} has been reassigned to you by the admin."
                : "A new lead {$this->lead->full_name} has been assigned to you.",
            'lead_id' => $this->lead->id,
            'lead_name' => $this->lead->full_name,
            'lead_phone' => $this->lead->phone,
        ];
    }
}
