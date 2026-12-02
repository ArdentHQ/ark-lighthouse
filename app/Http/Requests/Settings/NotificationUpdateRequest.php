<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\ChatApp;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class NotificationUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. A webhook app's URL
     * is only checked while the app is turned on, since turning it off keeps
     * the saved URL.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if (! $this->hasNotificationsAvailable()) {
            return array_fill_keys(User::NOTIFICATION_SETTINGS_WITHOUT_DELEGATES, ['required', 'boolean']);
        }

        $apps = array_map(fn (ChatApp $app): string => $app->value, $this->chatApps());

        $rules = [
            ...array_fill_keys(User::NOTIFICATION_PREFERENCES, ['required', 'boolean']),
            'notify_by_email' => ['required', 'boolean'],
            'chat_webhooks' => ['required', 'array:'.implode(',', $apps)],
        ];

        foreach ($this->chatApps() as $app) {
            $rules["chat_webhooks.{$app->value}"] = ['required', 'array:enabled,destination'];
            $rules["chat_webhooks.{$app->value}.enabled"] = ['required', 'boolean'];

            if (! $this->isTurningOn($app)) {
                continue;
            }

            foreach ($app->webhookUrlRules() as $field => $fieldRules) {
                $rules["chat_webhooks.{$app->value}.{$field}"] = $fieldRules;
            }
        }

        return $rules;
    }

    /**
     * An app that connects through the bot can only be turned on once a chat is connected.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var User $user */
                $user = $this->user();

                foreach ($this->chatApps() as $app) {
                    if ($app->connectsThroughBot() && $this->isTurningOn($app) && ! $user->chatWebhooks()->where('app', $app)->exists()) {
                        $validator->errors()->add("chat_webhooks.{$app->value}", __('Connect a chat to turn on :app notifications.', ['app' => $app->label()]));
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach ($this->chatApps() as $app) {
            $messages["chat_webhooks.{$app->value}.destination.required"] = __('Enter a webhook URL to turn on :app notifications.', ['app' => $app->label()]);
            $messages["chat_webhooks.{$app->value}.destination.url.required"] = __('Enter a webhook URL to turn on :app notifications.', ['app' => $app->label()]);
            $messages["chat_webhooks.{$app->value}.destination.url.regex"] = __('Enter a valid :app webhook URL.', ['app' => $app->label()]);
        }

        return $messages;
    }

    /**
     * The chat apps offered in the settings.
     *
     * @return list<ChatApp>
     */
    public function chatApps(): array
    {
        if (! $this->hasNotificationsAvailable()) {
            return [];
        }

        return array_values(array_filter(ChatApp::cases(), fn (ChatApp $app): bool => $app->isAvailable()));
    }

    public function isTurningOn(ChatApp $app): bool
    {
        return $this->boolean("chat_webhooks.{$app->value}.enabled");
    }

    /**
     * @return array<string, bool>
     */
    public function preferences(): array
    {
        /** @var array<string, bool> */
        return $this->safe()->only($this->hasNotificationsAvailable()
            ? [...User::NOTIFICATION_PREFERENCES, 'notify_by_email']
            : User::NOTIFICATION_SETTINGS_WITHOUT_DELEGATES);
    }

    private function hasNotificationsAvailable(): bool
    {
        /** @var User $user */
        $user = $this->user();

        return once($user->canManageNotifications(...));
    }

    /**
     * The webhook URL of every webhook app being turned on, keyed by the app.
     *
     * @return array<string, array<string, string>>
     */
    public function enabledDestinations(): array
    {
        $destinations = [];

        foreach ($this->chatApps() as $app) {
            if (! $app->connectsThroughBot() && $this->isTurningOn($app)) {
                /** @var array<string, string> $destination */
                $destination = $this->validated("chat_webhooks.{$app->value}.destination");

                $destinations[$app->value] = $destination;
            }
        }

        return $destinations;
    }
}
