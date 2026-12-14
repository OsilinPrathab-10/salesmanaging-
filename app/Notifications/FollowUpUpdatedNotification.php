<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\FollowUp;

class FollowUpUpdatedNotification extends Notification
{
    use Queueable;

    protected $followUp;
    protected $updatedBy;

    /**
     * Create a new notification instance.
     *
     * @param FollowUp $followUp
     * @param string $updatedBy
     */
    public function __construct(FollowUp $followUp, string $updatedBy)
    {
        $this->followUp = $followUp;
        $this->updatedBy = $updatedBy;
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
            'type' => 'FOLLOW_UP_UPDATED',
            'title' => 'Follow-up Updated',
            'body' => "Follow-up for {$this->followUp->lead->full_name} was updated by {$this->updatedBy}",
            'follow_up_id' => $this->followUp->id,
            'lead_id' => $this->followUp->lead_id,
            'lead_name' => $this->followUp->lead->full_name ?? 'Unknown',
            'scheduled_at' => $this->followUp->scheduled_at ? $this->followUp->scheduled_at->format('Y-m-d H:i:s') : null,
            'updated_by' => $this->updatedBy,
        ];
    }
}
