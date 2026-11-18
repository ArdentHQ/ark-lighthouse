<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireTwoFactorConfirmation;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\TwoFactorCodeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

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
     * Unlock sensitive settings for a while once the user enters a valid code.
     */
    public function confirmTwoFactor(TwoFactorCodeRequest $request): RedirectResponse
    {
        RequireTwoFactorConfirmation::markConfirmed($request);

        return back();
    }

    /**
     * Disable two-factor authentication once the user proves they still hold the authenticator.
     */
    public function disableTwoFactor(TwoFactorCodeRequest $request, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $disable($user);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Two-factor authentication disabled'),
            'message' => __('Your account no longer asks for a code at sign-in.'),
        ]);

        return back();
    }
}
