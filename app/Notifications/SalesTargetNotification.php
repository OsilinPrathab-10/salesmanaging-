<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\SalesTarget;

class SalesTargetNotification extends Notification
{
    use Queueable;

    protected $target;

    /**
     * Create a new notification instance.
     *
     * @param SalesTarget $target
     */
    public function __construct(SalesTarget $target)
    {
        $this->target = $target;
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
            'type' => 'SALES_TARGET_SET',
            'title' => 'New Sales Target Set',
            'body' => "A new {$this->target->period_type} target has been set for you.",
            'target_id' => $this->target->id,
            'period' => $this->target->period_type,
            'target_leads' => $this->target->target_leads,
            'target_revenue' => $this->target->target_revenue,
        ];
    }
}
