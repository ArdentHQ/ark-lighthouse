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

class VerifyEmailAddress extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(public readonly string $verificationUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Verify your email address'));
    }

    public function content(): Content
    {
        $expiresIn = CarbonInterval::minutes(Config::integer('auth.verification.expire', 60))->cascade()->forHumans();

        return $this->layoutContent('mail.account-action', 'mail.account-action-text', [
            'hero' => 'images/mail/verify-email-hero.png',
            'title' => __('Verify your email address'),
            'paragraphs' => [
                __('Confirm your email address to finish setting up your :app account.', ['app' => config('app.name')]),
            ],
            'actionLabel' => __('Verify email address'),
            'actionUrl' => $this->verificationUrl,
            'note' => __('This link expires in :time. If you didn\'t create an account, you can safely ignore this email.', ['time' => $expiresIn]),
            'preheader' => __('Confirm your email address to finish setting up your :app account.', ['app' => config('app.name')]),
        ]);
    }
}
