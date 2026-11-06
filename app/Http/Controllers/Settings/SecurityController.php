<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class SecurityController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->password,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Password updated'),
            'message' => __('Your password has been changed successfully.'),
        ]);

        return back();
    }

    /**
     * Disable two-factor authentication once the user proves they still hold the authenticator.
     */
    public function disableTwoFactor(
        Request $request,
        TwoFactorAuthenticationProvider $provider,
        DisableTwoFactorAuthentication $disable,
    ): RedirectResponse {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $isValidCode = $user->two_factor_secret !== null
            && $provider->verify(
                Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
                $request->string('code')->toString(),
            );

        if (! $isValidCode) {
            throw ValidationException::withMessages([
                'code' => __('Invalid or expired code. Try again with a new code.'),
            ]);
        }

        $disable($user);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Two-factor authentication disabled'),
            'message' => __('Your account no longer asks for a code at sign-in.'),
        ]);

        return back();
    }
}
