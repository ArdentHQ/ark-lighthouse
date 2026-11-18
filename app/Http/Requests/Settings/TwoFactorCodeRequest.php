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
            'code' => ['nullable', 'required_without:recovery_code', 'string'],
            'recovery_code' => ['nullable', 'required_without:code', 'string'],
        ];
    }

    /**
     * Check the authenticator code, or the recovery code when no authenticator
     * code is given, against the user's two-factor setup.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->filled('code')) {
                    if (! $this->isValidCode()) {
                        $validator->errors()->add('code', __('Invalid or expired code. Try again with a new code.'));
                    }

                    return;
                }

                if ($this->matchingRecoveryCode() === null) {
                    $validator->errors()->add('recovery_code', __('The recovery code is invalid or has already been used.'));
                }
            },
        ];
    }

    /**
     * Use up the recovery code so it can't be entered again.
     */
    protected function passedValidation(): void
    {
        $recoveryCode = $this->filled('code') ? null : $this->matchingRecoveryCode();

        if ($recoveryCode !== null) {
            $this->twoFactorUser()->replaceRecoveryCode($recoveryCode);
        }
    }

    private function isValidCode(): bool
    {
        $user = $this->twoFactorUser();

        return $user->two_factor_secret !== null
            && app(TwoFactorAuthenticationProvider::class)->verify(
                Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
                $this->string('code')->toString(),
            );
    }

    private function matchingRecoveryCode(): ?string
    {
        $user = $this->twoFactorUser();

        if ($user->two_factor_recovery_codes === null) {
            return null;
        }

        $recoveryCode = $this->string('recovery_code')->trim()->toString();

        return array_find(
            $user->recoveryCodes(),
            fn (string $code): bool => hash_equals($code, $recoveryCode),
        );
    }

    private function twoFactorUser(): User
    {
        /** @var User $user */
        $user = $this->user();

        return $user;
    }
}
