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
        $fields = $this->chatApp()->destinationRules();

        return [
            'enabled' => ['required', 'boolean'],
            'destination' => ['nullable', 'array:'.implode(',', array_keys($fields))],
            ...array_combine(
                array_map(fn (string $field): string => "destination.{$field}", array_keys($fields)),
                array_map(fn (array $rules): array => ['nullable', 'required_if_accepted:enabled', ...$rules], $fields),
            ),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination.*.required_if_accepted' => __('Enter a webhook URL to turn on :app notifications.', ['app' => $this->chatApp()->label()]),
            'destination.*.regex' => __('Enter a valid :app webhook URL.', ['app' => $this->chatApp()->label()]),
        ];
    }

    /**
     * The destination with its empty fields left out, or null when none are set.
     *
     * @return array<string, string>|null
     */
    public function destination(): ?array
    {
        /** @var array<string, string|null> $destination */
        $destination = $this->validated('destination') ?? [];

        return array_filter($destination, fn (?string $value): bool => $value !== null && $value !== '') ?: null;
    }

    public function chatApp(): ChatApp
    {
        /** @var ChatApp */
        return $this->route('chatApp');
    }
}
