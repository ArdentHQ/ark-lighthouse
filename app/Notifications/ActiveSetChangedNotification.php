<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationKind;
use App\Mail\ActiveSetChanged;
use App\Models\Delegate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ActiveSetChangedNotification extends CenterNotification implements ShouldQueueAfterCommit
{
    use Queueable, SerializesModels;

    /**
     * A change that includes a delegate leaving is listed as one that left,
     * since it needs attention.
     *
     * @param  Collection<int, Delegate>  $joined
     * @param  Collection<int, Delegate>  $left
     */
    public function __construct(
        public readonly int $round,
        public readonly Collection $joined,
        public readonly Collection $left,
    ) {
        $replacements = [
            'joined' => self::names($joined),
            'left' => self::names($left),
            'round' => number_format($round),
        ];

        [$kind, $message] = match (true) {
            $left->isEmpty() => [NotificationKind::DelegateJoinedActiveSet, __(':joined joined the active set in round :round.', $replacements)],
            $joined->isEmpty() => [NotificationKind::DelegateLeftActiveSet, __(':left left the active set in round :round.', $replacements)],
            default => [NotificationKind::DelegateLeftActiveSet, __(':joined joined and :left left the active set in round :round.', $replacements)],
        };

        parent::__construct($kind, $message);
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * The delegates are reloaded when the queued email runs, so a change
     * whose delegates were all deleted since has nothing left to email.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $channel !== 'mail' || $this->joined->isNotEmpty() || $this->left->isNotEmpty();
    }

    public function toMail(object $notifiable): Mailable
    {
        return new ActiveSetChanged($this->round, $this->joined, $this->left, route('dashboard'))
            ->to($notifiable);
    }

    /**
     * @param  Collection<int, Delegate>  $delegates
     */
    private static function names(Collection $delegates): string
    {
        return $delegates->map(fn (Delegate $delegate): string => $delegate->displayName())->join(', ', ' and ');
    }
}
