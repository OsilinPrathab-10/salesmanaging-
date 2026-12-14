<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Lead;

class StageSlaOverdueNotification extends Notification
{
    use Queueable;

    protected $lead;
    protected $daysInStage;
    protected $targetDays;
    protected $stageName;
    protected $isManagerAlert;

    /**
     * Create a new notification instance.
     */
    public function __construct(Lead $lead, int $daysInStage, int $targetDays, string $stageName, bool $isManagerAlert = false)
    {
        $this->lead = $lead;
        $this->daysInStage = $daysInStage;
        $this->targetDays = $targetDays;
        $this->stageName = $stageName;
        $this->isManagerAlert = $isManagerAlert;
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
        $prefix = $this->isManagerAlert ? "[Manager Alert] " : "";
        return [
            'type' => 'SLA_OVERDUE',
            'title' => 'SLA Overdue — Action Required',
            'body' => $prefix . "Lead '{$this->lead->full_name}' has been in '{$this->stageName}' for {$this->daysInStage} day(s) (SLA: {$this->targetDays} day(s)). Please follow up.",
            'lead_id' => $this->lead->id,
            'lead_name' => $this->lead->full_name,
            'stage_name' => $this->stageName,
            'days_in_stage' => $this->daysInStage,
            'target_days' => $this->targetDays,
        ];
    }
}
