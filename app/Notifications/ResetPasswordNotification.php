<?php

namespace App\Notifications;

use App\Support\Store;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token, public bool $isStaff = false)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $params = ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()];
        if ($this->isStaff) {
            $params['admin'] = 1;
        }
        $url = route('password.reset', $params);
        $minutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('Reset your ' . Store::name() . ' password')
            ->greeting('Hello ' . ($notifiable->name ?: 'there') . ',')
            ->line('We received a request to reset the password for your account.')
            ->action('Reset password', $url)
            ->line("This link expires in {$minutes} minutes.")
            ->line('If you did not ask for a password reset, you can ignore this email — your password will not change.');
    }
}
