<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use App\Models\Delegate;
use App\Networks\Network;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ActiveSetChanged extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(
        public readonly Delegate $delegate,
        public readonly bool $hasJoined,
        public readonly int $rank,
        public readonly string $delegateUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title());
    }

    public function content(): Content
    {
        $network = app(Network::class);
        $delegateTermSingular = $network->delegateTermSingular();
        $username = $this->delegate->displayName();

        return $this->layoutContent('mail.active-set-changed', 'mail.active-set-changed-text', [
            'title' => $this->title(),
            'username' => $username,
            'hasJoined' => $this->hasJoined,
            'rank' => $this->rank,
            'delegateUrl' => $this->delegateUrl,
            'delegateTermSingular' => $delegateTermSingular,
            'preheader' => $this->hasJoined
                ? __(':username entered the active forging set.', ['username' => $username])
                : __(':username dropped out of the active forging set.', ['username' => $username]),
        ]);
    }

    private function title(): string
    {
        $username = $this->delegate->displayName();

        return $this->hasJoined
            ? __(':username joined the active set', ['username' => $username])
            : __(':username left the active set', ['username' => $username]);
    }
}
