<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\ChatApp;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChatWebhookUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if (! $this->isEnabling()) {
            return [
                'enabled' => ['required', 'boolean'],
                'destination' => ['exclude'],
            ];
        }

        $fields = $this->chatApp()->destinationRules();

        return [
            'enabled' => ['required', 'boolean'],
            'destination' => ['required', 'array:'.implode(',', array_keys($fields))],
            ...array_combine(
                array_map(fn (string $field): string => "destination.{$field}", array_keys($fields)),
                array_map(fn (array $rules): array => ['required', ...$rules], $fields),
            ),
        ];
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

    public function isEnabling(): bool
    {
        return $this->boolean('enabled');
    }

    /**
     * The attributes to save. Turning a webhook off keeps its stored
     * destination, so it can't be blocked by what's in the URL field.
     *
     * @return array{enabled: bool, destination?: array<string, string>}
     */
    public function webhookAttributes(): array
    {
        if (! $this->isEnabling()) {
            return ['enabled' => false];
        }

        /** @var array<string, string> $destination */
        $destination = $this->validated('destination');

        return ['enabled' => true, 'destination' => $destination];
    }

    public function chatApp(): ChatApp
    {
        /** @var ChatApp */
        return $this->route('chatApp');
    }
}
