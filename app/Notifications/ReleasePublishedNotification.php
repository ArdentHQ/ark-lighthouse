<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseType;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;

class ReleasePublishedNotification extends CenterNotification
{
    /**
     * A network upgrade without a known activation is announced as urgent.
     *
     * @param  Collection<int, Delegate>  $delegates
     */
    public function __construct(
        public readonly Release $release,
        public readonly Collection $delegates,
        public readonly ?MilestoneActivation $activation,
    ) {
        $summary = match (true) {
            $release->type === ReleaseType::Regular => CenterNotification::regularRelease($release->version),
            $activation !== null => CenterNotification::networkUpgrade($release->version, $activation->height, $activation->activatesAt),
            default => CenterNotification::urgentNetworkUpgrade($release->version),
        };

        parent::__construct($summary->kind, $summary->message);
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): Mailable
    {
        return (new ReleasePublished($this->release, $this->delegates, $this->activation, route('dashboard')))
            ->to($notifiable);
    }
}
