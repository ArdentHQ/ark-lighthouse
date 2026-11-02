<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyNewEmail extends Notification
{
    use Queueable;

    public function __construct(public readonly User $user) {}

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
            ->subject(__('Verify Your New Email Address'))
            ->line(__('Please click the button below to confirm this as the new email address for your account.'))
            ->action(__('Verify Email Address'), $this->verificationUrl())
            ->line(__('Your current email address will stay active until you do. If you did not request this change, no further action is required.'));
    }

    private function verificationUrl(): string
    {
        return URL::temporarySignedRoute(
            'pending-email.verify',
            now()->addMinutes(Config::integer('auth.verification.expire', 60)),
            ['id' => $this->user->getKey(), 'hash' => sha1((string) $this->user->pending_email)],
        );
    }
}
