<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\ActiveSetChanged;
use App\Models\Delegate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * Emails the owner that one of their delegates joined or left the active set.
 * A delegate deleted before the email runs has nothing left to email.
 */
#[DeleteWhenMissingModels]
class DelegateActiveSetChangedNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly Delegate $delegate,
        public readonly bool $hasJoined,
        public readonly int $rank,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): Mailable
    {
        return new ActiveSetChanged($this->delegate, $this->hasJoined, $this->rank, route('dashboard'))
            ->to($notifiable);
    }
}
