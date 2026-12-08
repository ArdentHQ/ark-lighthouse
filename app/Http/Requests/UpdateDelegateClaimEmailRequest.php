<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\EmailChangeLimitRules;
use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Unique;

class UpdateDelegateClaimEmailRequest extends FormRequest
{
    use EmailChangeLimitRules, ProfileValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Unique|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'email' => [...$this->emailRules($this->user()?->id), 'different:current_email'],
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
            'email.different' => __('Enter a different email address'),
        ];
    }

    /**
     * Compare the new email against the one the account has now.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['current_email' => $this->user()?->email]);
    }
}
