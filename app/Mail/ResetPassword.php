<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Config;

class ResetPassword extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(
        public readonly string $resetUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Reset your password'));
    }

    public function content(): Content
    {
        $expiresInMinutes = Config::integer('auth.passwords.users.expire', 60);

        return $this->layoutContent('mail.reset-password', 'mail.reset-password-text', [
            'url' => $this->resetUrl,
            'expiresInMinutes' => $expiresInMinutes,
            'preheader' => __('Reset the password for your :app account.', ['app' => config('app.name')]),
        ]);
    }
}
