<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\ConfirmNewEmail;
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
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): ConfirmNewEmail
    {
        return new ConfirmNewEmail(
            user: $this->user,
            verificationUrl: $this->verificationUrl(),
            newEmail: (string) $this->user->pending_email,
        );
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
