<?php

declare(strict_types=1);

namespace App\Mail;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseType;
use App\Models\Delegate;
use App\Models\Release;
use App\Networks\Network;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use TijsVerkoyen\CssToInlineStyles\CssToInlineStyles;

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

    /**
     * Media queries can't be inlined and are dropped from the stylesheet, so
     * they live in the template's <style> tag instead.
     */
    public function content(): Content
    {
        $data = $this->viewData();

        return new Content(
            text: 'mail.release-published-text',
            with: $data,
            htmlString: (new CssToInlineStyles)->convert(
                view('mail.release-published', $data)->render(),
                File::get(resource_path('css/mail/release-published.css')),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(): array
    {
        [$appNamePrefix, $appNameSuffix] = array_pad(explode(' ', config()->string('app.name'), 2), 2, '');
        $network = app(Network::class);

        return [
            'release' => $this->release,
            'delegates' => $this->delegates,
            'activation' => $this->activation,
            'reviewUrl' => $this->reviewUrl,
            'isNetworkUpgrade' => $this->release->type === ReleaseType::NetworkUpgrade,
            'appNamePrefix' => $appNamePrefix,
            'appNameSuffix' => $appNameSuffix,
            'delegateTermSingular' => $network->delegateTermSingular(),
            'delegateTermPlural' => $network->delegateTermPlural(),
            'details' => $this->details(),
            'preheader' => $this->preheader(),
        ];
    }

    /**
     * @return list<array{label: string, value: string, isMobileOnly: bool}>
     */
    private function details(): array
    {
        $version = ['label' => __('Core version'), 'value' => $this->release->version, 'isMobileOnly' => true];

        if ($this->activation === null) {
            return [$version];
        }

        return [
            $version,
            ['label' => __('Activates'), 'value' => $this->estimatedActivation($this->activation), 'isMobileOnly' => false],
            ['label' => __('Activation height'), 'value' => number_format($this->activation->height), 'isMobileOnly' => false],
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
