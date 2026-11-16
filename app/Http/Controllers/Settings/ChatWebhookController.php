<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Enums\ChatApp;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ChatWebhookCheckRequest;
use App\Http\Requests\Settings\ChatWebhookUpdateRequest;
use App\Models\User;
use App\Notifications\Channels\ChatWebhookChannel;
use App\Notifications\ChatWebhookCheck;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ChatWebhookController extends Controller
{
    /**
     * Save the app's webhook URL and turn it on.
     */
    public function update(ChatWebhookUpdateRequest $request, ChatApp $chatApp): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->chatWebhooks()->updateOrCreate(['app' => $chatApp], [
            'enabled' => true,
            'destination' => $request->destination(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __(':app webhook saved', ['app' => $chatApp->label()]),
            'message' => __('Notifications will be posted to your :app webhook.', ['app' => $chatApp->label()]),
        ]);

        return back();
    }

    /**
     * Pause or resume the app, keeping its destination.
     */
    public function toggle(Request $request, ChatApp $chatApp): RedirectResponse
    {
        $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $webhook = $user->chatWebhooks()->where('app', $chatApp)->firstOrFail();
        $webhook->update(['enabled' => $request->boolean('enabled')]);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __(':app settings updated', ['app' => $chatApp->label()]),
            'message' => $webhook->enabled
                ? __('Notifications will be posted to :app.', ['app' => $chatApp->label()])
                : __('Notifications will no longer be posted to :app.', ['app' => $chatApp->label()]),
        ]);

        return back();
    }

    public function check(ChatWebhookCheckRequest $request, ChatApp $chatApp): RedirectResponse
    {
        abort_unless($chatApp->isAvailable(), 404);

        try {
            Notification::route(ChatWebhookChannel::ROUTE, [$chatApp->value => $request->destination()])
                ->notifyNow(new ChatWebhookCheck($chatApp));
        } catch (ConnectionException|RequestException $exception) {
            $field = $chatApp->connectsThroughBot() ? 'destination' : 'destination.url';

            throw ValidationException::withMessages([$field => match (true) {
                $exception instanceof ConnectionException => __(':app could not be reached. Try again in a moment.', ['app' => $chatApp->label()]),
                $chatApp->connectsThroughBot() => __(':app did not accept the test message. Connect the chat again.', ['app' => $chatApp->label()]),
                default => __(':app did not accept the test message. Check the webhook URL and try again.', ['app' => $chatApp->label()]),
            }]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Test message sent'),
            'message' => __('Check :app for the test message.', ['app' => $chatApp->label()]),
        ]);

        return back();
    }
}
