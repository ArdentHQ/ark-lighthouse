<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Enums\ChatApp;
use App\Models\User;
use App\Notifications\Contracts\SendsChatMessage;
use App\Notifications\Messages\ChatMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Notifications\AnonymousNotifiable;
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
     * @param  array<string, string>  $destination
     * @return array<string, mixed>
     */
    abstract protected function payload(ChatMessage $message, array $destination): array;

    /**
     * @param  array<string, string>  $destination
     */
    protected function endpoint(array $destination): ?string
    {
        return $destination['url'] ?? null;
    }

    /**
     * The Telegram bot answers 404 for a bad bot token, which is ours to
     * fix, so only a blocked bot counts as gone there.
     *
     * @return list<int>
     */
    private function goneStatuses(): array
    {
        return $this->app()->connectsThroughBot() ? [403] : [403, 404, 410];
    }

    /**
     * A connection error names the URL, which can hold a secret, so it is
     * replaced before it reaches the logs. A destination the app reports as
     * forbidden, missing or gone is turned off rather than retried.
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function send(User|AnonymousNotifiable $notifiable, Notification&SendsChatMessage $notification): void
    {
        $destinations = $notifiable->routeNotificationFor(self::ROUTE, $notification);
        $destination = is_array($destinations) ? ($destinations[$this->app()->value] ?? null) : null;
        $endpoint = is_array($destination) ? $this->endpoint($destination) : null;

        if ($endpoint === null) {
            return;
        }

        try {
            Http::timeout(10)
                ->withoutRedirecting()
                ->post($endpoint, $this->payload($notification->toChatMessage($notifiable), $destination))
                ->throw();
        } catch (ConnectionException) {
            throw new ConnectionException("Could not reach {$this->app()->label()}.");
        } catch (RequestException $exception) {
            if (! $notifiable instanceof User || ! in_array($exception->response->status(), $this->goneStatuses(), true)) {
                throw $exception;
            }

            $notifiable->chatWebhooks()->where('app', $this->app())->update(['enabled' => false]);
        }
    }
}
