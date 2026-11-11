<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\ChatApp;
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
        $fields = $this->chatApp()->destinationRules();

        return [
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
