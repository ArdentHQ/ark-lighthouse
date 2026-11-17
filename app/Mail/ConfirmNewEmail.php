<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Config;

class ConfirmNewEmail extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $verificationUrl,
        public readonly string $newEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Confirm your new email address'));
    }

    public function content(): Content
    {
        $expiresInMinutes = Config::integer('auth.verification.expire', 60);

        return $this->layoutContent('mail.confirm-new-email', 'mail.confirm-new-email-text', [
            'url' => $this->verificationUrl,
            'newEmail' => $this->newEmail,
            'expiresInHours' => (int) ceil($expiresInMinutes / 60),
            'preheader' => __('Confirm your new email address for your :app account.', ['app' => config('app.name')]),
        ]);
    }
}
