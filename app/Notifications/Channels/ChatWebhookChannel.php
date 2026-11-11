<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Enums\ChatApp;
use App\Notifications\Contracts\SendsChatMessage;
use App\Notifications\Messages\ChatMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;

abstract class ChatWebhookChannel
{
    /**
     * Resolves to `routeNotificationForChatWebhook()`, which returns the
     * destinations keyed by app, e.g. `['slack' => ['url' => '...']]`.
     */
    public const string ROUTE = 'chat-webhook';

    abstract protected function app(): ChatApp;

    /**
     * @return array<string, mixed>
     */
    abstract protected function payload(ChatMessage $message): array;

    /**
     * @param  array<string, string>  $destination
     */
    protected function endpoint(array $destination): ?string
    {
        return $destination['url'] ?? null;
    }

    public function send(object $notifiable, Notification&SendsChatMessage $notification): void
    {
        if (! method_exists($notifiable, 'routeNotificationFor')) {
            return;
        }

        $destinations = $notifiable->routeNotificationFor(self::ROUTE, $notification);
        $destination = is_array($destinations) ? ($destinations[$this->app()->value] ?? null) : null;
        $endpoint = is_array($destination) ? $this->endpoint($destination) : null;

        if ($endpoint === null || $endpoint === '') {
            return;
        }

        Http::timeout(10)
            ->withoutRedirecting()
            ->post($endpoint, $this->payload($notification->toChatMessage($notifiable)))
            ->throw();
    }
}
