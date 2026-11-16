<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\ChatApp;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChatWebhookUpdateRequest extends FormRequest
{
    /**
     * A bot app's chat is connected from Telegram, not entered here.
     */
    public function authorize(): bool
    {
        return ! $this->chatApp()->connectsThroughBot();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->chatApp()->destinationRequestRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination.required' => __('Enter a webhook URL to turn on :app notifications.', ['app' => $this->chatApp()->label()]),
            'destination.*.required' => __('Enter a webhook URL to turn on :app notifications.', ['app' => $this->chatApp()->label()]),
            'destination.*.regex' => __('Enter a valid :app webhook URL.', ['app' => $this->chatApp()->label()]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function destination(): array
    {
        /** @var array<string, string> */
        return $this->validated('destination');
    }

    public function chatApp(): ChatApp
    {
        /** @var ChatApp */
        return $this->route('chatApp');
    }
}
