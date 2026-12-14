<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewPasswordNotification extends Notification
{

    /**
     * The new generated password.
     *
     * @var string
     */
    protected $password;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $password)
    {
        $this->password = $password;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your New Password')
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('You requested a password reset for your account.')
            ->line('Your new temporary password is:')
            ->line('**' . $this->password . '**')
            ->line('Please use this password to login to your account.')
            ->line('For security reasons, we recommend changing this password after logging in.')
            ->line('If you did not request a password reset, please contact support immediately.')
            ->salutation('Regards, ' . config('app.name'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
