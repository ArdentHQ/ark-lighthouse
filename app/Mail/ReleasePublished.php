<?php

declare(strict_types=1);

namespace App\Mail;

use App\Data\MilestoneActivation;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReleasePublished extends Mailable
{
    use Queueable, SerializesModels;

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
        return new Content(
            view: 'mail.release-published',
        );
    }
}
