<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\RendersMailLayout;
use App\Models\Delegate;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MilestoneReminder extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    /**
     * @param  Collection<int, Delegate>  $delegates  Delegates not yet marked as updated.
     */
    public function __construct(
        public readonly string $version,
        public readonly int $activationHeight,
        public readonly CarbonInterface $activatesAt,
        public readonly Collection $delegates,
        public readonly string $reviewUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Upcoming milestone reminder'));
    }

    public function content(): Content
    {
        $hoursUntilActivation = (int) max(1, ceil(now()->diffInMinutes($this->activatesAt) / 60));
        $estimatedActivation = $this->activatesAt->utc()->format('j M Y, H:i').' UTC';

        return $this->layoutContent('mail.milestone-reminder', 'mail.milestone-reminder-text', [
            'version' => $this->version,
            'activationHeight' => $this->activationHeight,
            'estimatedActivation' => $estimatedActivation,
            'hoursUntilActivation' => $hoursUntilActivation,
            'delegates' => $this->delegates,
            'reviewUrl' => $this->reviewUrl,
            'preheader' => __('Milestone :height activates in about :hours hours. Update to Core :version before activation.', [
                'height' => number_format($this->activationHeight),
                'hours' => $hoursUntilActivation,
                'version' => $this->version,
            ]),
        ]);
    }
}
