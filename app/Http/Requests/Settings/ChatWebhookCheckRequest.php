<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\ChatApp;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChatWebhookCheckRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->chatApp()->connectsThroughBot() ? [] : $this->chatApp()->destinationRequestRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination.required' => __('Enter a webhook URL to send a test message.'),
            'destination.*.required' => __('Enter a webhook URL to send a test message.'),
            'destination.*.regex' => __('Enter a valid :app webhook URL.', ['app' => $this->chatApp()->label()]),
        ];
    }

    /**
     * The entered destination to try before saving it, or the chat a bot
     * app is connected to.
     *
     * @return array<string, string>
     */
    public function destination(): array
    {
        if (! $this->chatApp()->connectsThroughBot()) {
            /** @var array<string, string> */
            return $this->validated('destination');
        }

        /** @var User $user */
        $user = $this->user();

        return $user->chatWebhooks()->where('app', $this->chatApp())->firstOrFail()->destination;
    }

    public function chatApp(): ChatApp
    {
        /** @var ChatApp */
        return $this->route('chatApp');
    }
}
