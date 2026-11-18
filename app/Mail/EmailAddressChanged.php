<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class EmailAddressChanged extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(
        public readonly string $newEmail,
        public readonly CarbonInterface $changedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your email address has been changed'));
    }

    public function content(): Content
    {
        return $this->layoutContent('mail.email-changed', 'mail.email-changed-text', [
            'details' => [
                ['label' => __('New email'), 'value' => $this->maskedNewEmail()],
                ['label' => __('Changed at'), 'value' => __(':date UTC', ['date' => $this->changedAt->clone()->utc()->format('j M Y, H:i')])],
            ],
            'supportUrl' => config()->string('app.support_url'),
            'preheader' => __('The email address associated with your :app account has been successfully changed.', ['app' => config('app.name')]),
        ]);
    }

    /**
     * Only hints at the new address, since this mail goes to the old one and
     * may be read by whoever no longer owns the account.
     */
    private function maskedNewEmail(): string
    {
        [$name, $domain] = explode('@', $this->newEmail, 2) + [1 => ''];

        return Str::substr($name, 0, 1).'•••@'.$domain;
    }
}
