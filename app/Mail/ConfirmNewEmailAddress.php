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
use Illuminate\Support\HtmlString;

class ConfirmNewEmailAddress extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(
        public readonly string $newEmail,
        public readonly string $verificationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Confirm your new email address'));
    }

    public function content(): Content
    {
        $expiresIn = CarbonInterval::minutes(Config::integer('auth.verification.expire', 60))->cascade()->forHumans();

        return $this->layoutContent('mail.account-action', 'mail.account-action-text', [
            'hero' => 'images/mail/confirm-email-hero.png',
            'title' => __('Confirm your new email address'),
            'paragraphs' => [
                new HtmlString(__('You requested to change the email address on your :app account to :email.', [
                    'app' => e(config()->string('app.name')),
                    'email' => '<strong>'.e($this->newEmail).'</strong>',
                ])),
                __('Click the button below to confirm it. Until you do, we\'ll keep using your current address.'),
            ],
            'actionLabel' => __('Verify email address'),
            'actionUrl' => $this->verificationUrl,
            'note' => __('This link expires in :time. If you didn\'t request this, ignore this email and your address won\'t change. We\'d also recommend changing your password.', ['time' => $expiresIn]),
            'preheader' => __('Confirm :email as the new email address for your :app account.', ['email' => $this->newEmail, 'app' => config('app.name')]),
        ]);
    }
}
