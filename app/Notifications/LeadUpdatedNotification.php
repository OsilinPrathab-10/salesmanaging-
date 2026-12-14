<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Lead;

class LeadUpdatedNotification extends Notification
{
    use Queueable;

    protected $lead;
    protected $updatedFields;
    protected $updatedBy;

    /**
     * Create a new notification instance.
     *
     * @param Lead $lead
     * @param array $updatedFields
     * @param string $updatedBy
     */
    public function __construct(Lead $lead, array $updatedFields, string $updatedBy)
    {
        $this->lead = $lead;
        $this->updatedFields = $updatedFields;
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
        $fieldsList = implode(', ', array_keys($this->updatedFields));

        return [
            'type' => 'LEAD_UPDATED',
            'title' => 'Lead Updated',
            'body' => "Lead {$this->lead->full_name} was updated by {$this->updatedBy}. Fields changed: {$fieldsList}",
            'lead_id' => $this->lead->id,
            'lead_name' => $this->lead->full_name,
            'updated_fields' => $this->updatedFields,
            'updated_by' => $this->updatedBy,
        ];
    }
}
