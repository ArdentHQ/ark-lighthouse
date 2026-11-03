<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationKind;
use Illuminate\Notifications\Notification;

/**
 * A short heads up listed in the user's notification center. The details
 * live in the matching email, so only the message is stored.
 */
class CenterNotification extends Notification
{
    public function __construct(
        public readonly NotificationKind $kind,
        public readonly string $message,
    ) {}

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
     * Store the kind as the type so the center can list only its own notifications.
     */
    public function databaseType(object $notifiable): string
    {
        return $this->kind->value;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
        ];
    }
}
