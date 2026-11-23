<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Enums\ChatApp;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\NotificationUpdateRequest;
use App\Models\ChatWebhook;
use App\Models\User;
use App\Notifications\Channels\ChatWebhookChannel;
use App\Notifications\ChatWebhookCheck;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class NotificationController extends Controller
{
    /**
     * Update the optional notifications and the chat apps they are posted to.
     * Mandatory releases are always sent. A new webhook URL gets a test
     * message first, and nothing is saved when an app rejects it. An app that
     * connects through the bot keeps the chat it was connected to.
     */
    public function update(NotificationUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $destinations = $request->enabledDestinations();
        $savedDestinations = $user->chatWebhooks
            ->mapWithKeys(fn (ChatWebhook $webhook): array => [$webhook->app->value => $webhook->destination]);

        foreach ($request->chatApps() as $app) {
            $destination = $destinations[$app->value] ?? null;

            if ($destination !== null && $savedDestinations->get($app->value) !== $destination) {
                $this->sendTestMessage($app, $destination);
            }
        }

        DB::transaction(function () use ($request, $user, $destinations): void {
            $user->forceFill($request->preferences())->save();

            foreach ($request->chatApps() as $app) {
                if (array_key_exists($app->value, $destinations)) {
                    $user->chatWebhooks()->updateOrCreate(['app' => $app], [
                        'enabled' => true,
                        'destination' => $destinations[$app->value],
                    ]);
                } else {
                    $user->chatWebhooks()->where('app', $app)->update([
                        'enabled' => $app->connectsThroughBot() && $request->isTurningOn($app),
                    ]);
                }
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Notification settings updated'),
            'message' => __('Your notification preferences have been saved.'),
        ]);

        return back();
    }

    /**
     * @param  array<string, string>  $destination
     */
    private function sendTestMessage(ChatApp $app, array $destination): void
    {
        try {
            Notification::route(ChatWebhookChannel::ROUTE, [$app->value => $destination])
                ->notifyNow(new ChatWebhookCheck($app));
        } catch (ConnectionException|RequestException) {
            throw ValidationException::withMessages([
                "chat_webhooks.{$app->value}" => __('The webhook URL is invalid or no longer active. Please check the URL and try again.'),
            ]);
        }
    }
}
