<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Lead;

class LeadRemovedNotification extends Notification
{
    use Queueable;

    protected $lead;
    protected $toUserName;

    /**
     * @param Lead   $lead         The lead that was reassigned away
     * @param string $toUserName   Name of the user the lead was reassigned TO
     */
    public function __construct(Lead $lead, string $toUserName)
    {
        $this->lead       = $lead;
        $this->toUserName = $toUserName;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'LEAD_REMOVED',
            'title'      => 'Lead Reassigned Away',
            'body'       => "Lead \"{$this->lead->full_name}\" has been reassigned from you to {$this->toUserName} by the admin.",
            'lead_id'    => $this->lead->id,
            'lead_name'  => $this->lead->full_name,
            'lead_phone' => $this->lead->phone,
            'to_user'    => $this->toUserName,
        ];
    }
}
