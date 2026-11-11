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
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ChatWebhookController extends Controller
{
    public function update(ChatWebhookUpdateRequest $request, ChatApp $chatApp): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->chatWebhooks()->updateOrCreate(['app' => $chatApp], [
            'enabled' => $request->boolean('enabled'),
            'destination' => $request->destination(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __(':app settings updated', ['app' => $chatApp->label()]),
            'message' => $request->boolean('enabled')
                ? __('Notifications will be posted to your :app webhook.', ['app' => $chatApp->label()])
                : __('Notifications will no longer be posted to :app.', ['app' => $chatApp->label()]),
        ]);

        return back();
    }

    public function check(ChatWebhookCheckRequest $request, ChatApp $chatApp): RedirectResponse
    {
        try {
            Notification::route(ChatWebhookChannel::ROUTE, [$chatApp->value => $request->destination()])
                ->notifyNow(new ChatWebhookCheck($chatApp));
        } catch (ConnectionException|RequestException) {
            throw ValidationException::withMessages([
                'destination.url' => __(':app did not accept the test message. Check the webhook URL and try again.', ['app' => $chatApp->label()]),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Test message sent'),
            'message' => __('Check your :app channel for the test message.', ['app' => $chatApp->label()]),
        ]);

        return back();
    }
}
