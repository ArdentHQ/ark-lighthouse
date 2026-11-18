<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use Carbon\CarbonInterval;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Config;

class ResetPassword extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(public readonly string $resetUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Reset your password'));
    }

    public function content(): Content
    {
        $expiresIn = CarbonInterval::minutes(Config::integer('auth.passwords.users.expire', 60))->cascade()->forHumans();

        return $this->layoutContent('mail.account-action', 'mail.account-action-text', [
            'hero' => 'images/mail/reset-password-hero.png',
            'title' => __('Reset your password'),
            'paragraphs' => [
                __('We received a request to reset the password for your :app account.', ['app' => config('app.name')]),
            ],
            'actionLabel' => __('Reset password'),
            'actionUrl' => $this->resetUrl,
            'note' => __('This link expires in :time. If you didn\'t request a password reset, you can safely ignore this email.', ['time' => $expiresIn]),
            'preheader' => __('Reset your :app password.', ['app' => config('app.name')]),
        ]);
    }
}
