<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Data\ClaimChallenge;
use App\Data\SignedMessage;
use App\Models\Delegate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

class StoreDelegateClaimAccountRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Runs before validation, so the email can't be checked against existing
     * accounts until the delegate's ownership has been proven.
     */
    public function authorize(): bool
    {
        /** @var Delegate $delegate */
        $delegate = $this->route('delegate');
        $challenge = ClaimChallenge::find($this->session(), $delegate);

        if (
            $challenge === null
            || $challenge->signature === null
            || $challenge->isExpired()
            || ! SignedMessage::fromInput($challenge->signature)->verify($challenge->message, $delegate->public_key)
        ) {
            throw ValidationException::withMessages([
                'challenge' => __('Your ownership verification expired. Sign a new message to continue.'),
            ]);
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Password|Unique|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.email' => __('Enter a valid email address'),
            'password.confirmed' => __('Passwords do not match.'),
        ];
    }
}
