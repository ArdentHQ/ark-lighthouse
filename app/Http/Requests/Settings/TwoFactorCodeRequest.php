<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class TwoFactorCodeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string'],
        ];
    }

    /**
     * Check the code against the user's authenticator once it is present.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->isValidCode()) {
                    return;
                }

                $validator->errors()->add('code', __('Invalid or expired code. Try again with a new code.'));
            },
        ];
    }

    private function isValidCode(): bool
    {
        /** @var User $user */
        $user = $this->user();

        return $user->two_factor_secret !== null
            && app(TwoFactorAuthenticationProvider::class)->verify(
                Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
                $this->string('code')->toString(),
            );
    }
}
