<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\ConfirmNewEmailAddress;
use App\Models\User;
use Illuminate\Bus\Queueable;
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
    public function toMail(object $notifiable): ConfirmNewEmailAddress
    {
        $email = (string) $this->user->pending_email;

        return new ConfirmNewEmailAddress($email, $this->verificationUrl())->to($email);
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
