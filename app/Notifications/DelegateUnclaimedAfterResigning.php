<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Delegate;
use Illuminate\Notifications\Notification;

/**
 * Tells the user that a delegate they claimed resigned and was removed from
 * their account, shown as a banner until they dismiss it.
 */
class DelegateUnclaimedAfterResigning extends Notification
{
    public function __construct(private readonly Delegate $delegate) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{username: string|null, address: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'username' => $this->delegate->username,
            'address' => $this->delegate->address,
        ];
    }
}
