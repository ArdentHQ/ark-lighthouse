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

class EmailChanged extends Mailable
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
            'newEmail' => $this->newEmail,
            'changedAt' => $this->changedAt->utc()->format('j M Y, H:i').' UTC',
            'supportUrl' => config()->string('app.support_url'),
            'preheader' => __('The email address on your :app account has been successfully changed.', ['app' => config('app.name')]),
        ]);
    }
}
