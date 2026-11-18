<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use App\Models\Delegate;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MissedBlock extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    public function __construct(
        public readonly Delegate $delegate,
        public readonly int $blockHeight,
        public readonly CarbonInterface $missedAt,
        public readonly string $reviewUrl,
    ) {}

    public function envelope(): Envelope
    {
        $term = __('delegate');

        return new Envelope(subject: __('Your :delegate missed a block', ['delegate' => $term]));
    }

    public function content(): Content
    {
        $delegateTermSingular = __('delegate');

        return $this->layoutContent('mail.missed-block', 'mail.missed-block-text', [
            'username' => $this->delegate->username,
            'blockHeight' => $this->blockHeight,
            'missedAt' => $this->missedAt->utc()->format('j M Y, H:i').' UTC',
            'reviewUrl' => $this->reviewUrl,
            'delegateTermSingular' => $delegateTermSingular,
            'preheader' => __('Your :delegate :username missed a scheduled block.', [
                'delegate' => $delegateTermSingular,
                'username' => $this->delegate->username,
            ]),
        ]);
    }
}
