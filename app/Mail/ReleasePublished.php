<?php

declare(strict_types=1);

namespace App\Mail;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseType;
use App\Mail\Concerns\RendersMailLayout;
use App\Models\Delegate;
use App\Models\Release;
use App\Networks\Network;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReleasePublished extends Mailable
{
    use Queueable, RendersMailLayout, SerializesModels;

    /**
     * @param  Collection<int, Delegate>  $delegates
     */
    public function __construct(
        public readonly Release $release,
        public readonly Collection $delegates,
        public readonly ?MilestoneActivation $activation,
        public readonly string $reviewUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __(':version - :title', ['version' => $this->release->version, 'title' => $this->release->title]),
        );
    }

    public function content(): Content
    {
        return $this->layoutContent('mail.release-published', 'mail.release-published-text', $this->viewData());
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(): array
    {
        $network = app(Network::class);

        return [
            'release' => $this->release,
            'delegates' => $this->delegates,
            'activation' => $this->activation,
            'estimatedActivation' => $this->activation !== null ? $this->estimatedActivation($this->activation) : null,
            'reviewUrl' => $this->reviewUrl,
            'isNetworkUpgrade' => $this->release->type === ReleaseType::NetworkUpgrade,
            'delegateTermPlural' => $network->delegateTermPlural(),
            'preheader' => $this->preheader(),
        ];
    }

    private function preheader(): string
    {
        if ($this->activation === null) {
            return __(':version is available.', ['version' => $this->release->version]);
        }

        return __(':version activates at height :height, :date.', [
            'version' => $this->release->version,
            'height' => number_format($this->activation->height),
            'date' => $this->estimatedActivation($this->activation),
        ]);
    }

    private function estimatedActivation(MilestoneActivation $activation): string
    {
        return __('est. :date UTC', ['date' => $activation->activatesAt->utc()->format('j M, H:i')]);
    }
}
