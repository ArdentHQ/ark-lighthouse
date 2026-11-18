<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;

class EmailAddressChanged extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(
        public readonly string $oldEmail,
        public readonly string $newEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your email address has been changed'));
    }

    public function content(): Content
    {
        return $this->layoutContent('mail.account-action', 'mail.account-action-text', [
            'hero' => 'images/mail/email-changed-hero.png',
            'title' => __('Your email address has been changed'),
            'paragraphs' => [
                new HtmlString(__('The email address on your :app account has been changed to :email.', [
                    'app' => e(config()->string('app.name')),
                    'email' => '<strong>'.e($this->newEmail).'</strong>',
                ])),
                __('If you didn\'t make this change, contact support immediately.'),
            ],
            'actionLabel' => __('Manage account'),
            'actionUrl' => route('settings.edit'),
            'note' => __('If you didn\'t request this change, we recommend changing your password right away.'),
            'preheader' => __('The email address on your :app account has been updated.', ['app' => config('app.name')]),
        ]);
    }
}
