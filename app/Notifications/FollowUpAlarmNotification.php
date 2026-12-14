<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\FollowUp;

class FollowUpAlarmNotification extends Notification
{
    use Queueable;

    protected $followUp;

    /**
     * Create a new notification instance.
     *
     * @param FollowUp $followUp
     */
    public function __construct(FollowUp $followUp)
    {
        $this->followUp = $followUp;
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
            'type' => 'LEAD_ALARM',
            'title' => 'Follow-up Reminder',
            'body' => "Follow-up scheduled for {$this->followUp->lead->full_name}" . ($this->followUp->scheduled_at ? " at {$this->followUp->scheduled_at->format('h:i A')}" : ""),
            'lead_id' => $this->followUp->lead_id,
            'lead_name' => $this->followUp->lead->full_name ?? 'Unknown',
            'lead_phone' => $this->followUp->lead->phone ?? '',
            'follow_up_id' => $this->followUp->id,
            'scheduled_at' => $this->followUp->scheduled_at ? $this->followUp->scheduled_at->format('Y-m-d H:i:s') : null,
            'notes' => $this->followUp->notes ?? '',
        ];
    }
}
