<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ChatApp;
use App\Networks\Network;
use App\Notifications\Contracts\SendsChatMessage;
use App\Notifications\Messages\ChatMessage;
use Illuminate\Notifications\Notification;

class ChatWebhookCheck extends Notification implements SendsChatMessage
{
    public function __construct(public readonly ChatApp $app) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [$this->app->channel()];
    }

    public function toChatMessage(object $notifiable): ChatMessage
    {
        return new ChatMessage(
            __('Test notification'),
            __(':app notifications from :name are set up. Network upgrades, releases and :delegate alerts will show up here.', [
                'app' => $this->app->label(),
                'name' => config('app.name'),
                'delegate' => app(Network::class)->delegateTermSingular(),
            ]),
        );
    }
}
