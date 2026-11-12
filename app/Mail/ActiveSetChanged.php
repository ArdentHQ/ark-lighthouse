<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use App\Models\Delegate;
use App\Networks\Network;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ActiveSetChanged extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    /**
     * @param  Collection<int, Delegate>  $joined
     * @param  Collection<int, Delegate>  $left
     */
    public function __construct(
        public readonly int $round,
        public readonly Collection $joined,
        public readonly Collection $left,
        public readonly string $dashboardUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title());
    }

    public function content(): Content
    {
        return $this->layoutContent('mail.active-set-changed', 'mail.active-set-changed-text', [
            'title' => $this->title(),
            'formattedRound' => number_format($this->round),
            'hasLeft' => $this->left->isNotEmpty(),
            'changes' => $this->changes(),
            'dashboardUrl' => $this->dashboardUrl,
            'preheader' => __(':title in round :round.', ['title' => $this->title(), 'round' => number_format($this->round)]),
        ]);
    }

    /**
     * Names the delegate when only one changed, which is the usual case.
     */
    private function title(): string
    {
        $changes = $this->changes();

        if (count($changes) > 1) {
            return __('Your :delegates moved in the active set', ['delegates' => app(Network::class)->delegateTermPlural()]);
        }

        return $changes[0]['hasJoined']
            ? __(':username joined the active set', ['username' => $changes[0]['username']])
            : __(':username left the active set', ['username' => $changes[0]['username']]);
    }

    /**
     * @return list<array{username: string, hasJoined: bool}>
     */
    private function changes(): array
    {
        return [
            ...$this->joined->map(fn (Delegate $delegate): array => ['username' => $delegate->displayName(), 'hasJoined' => true]),
            ...$this->left->map(fn (Delegate $delegate): array => ['username' => $delegate->displayName(), 'hasJoined' => false]),
        ];
    }
}
