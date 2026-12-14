<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\EmailUpdateRequest;
use App\Mail\EmailAddressChanged;
use App\Models\User;
use App\Notifications\VerifyNewEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class EmailController extends Controller
{
    /**
     * Keep the new address aside and send it a verification link. The current
     * address stays in use until the link is opened.
     */
    public function update(EmailUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $email = $request->string('email')->toString();

        $user->forceFill(['pending_email' => $email])->save();
        $user->recordEmailChange();

        Notification::route('mail', $email)->notify(new VerifyNewEmail($user));

        Inertia::flash('toast', [
            'type' => 'info',
            'title' => __('Check your inbox'),
            'message' => __('We sent a verification link to :email. Your email address will be updated after verification.', ['email' => $email]),
        ]);

        return back();
    }

    /**
     * Swap in the pending address once its verification link is opened.
     */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless((string) $user->getKey() === $id, 403);
        abort_if($user->pending_email === null || ! hash_equals(sha1($user->pending_email), $hash), 403);

        if (User::query()->where('email', $user->pending_email)->exists()) {
            $user->forceFill(['pending_email' => null])->save();

            Inertia::flash('toast', [
                'type' => 'error',
                'title' => __('Email not updated'),
                'message' => __('That email address is already in use by another account.'),
            ]);

            return to_route('settings.edit');
        }

        $previousEmail = $user->email;
        $newEmail = $user->pending_email;

        $user->forceFill([
            'email' => $newEmail,
            'email_verified_at' => now(),
            'pending_email' => null,
        ])->save();

        Mail::to($previousEmail)->send(new EmailAddressChanged($newEmail, now()));

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Email updated'),
            'message' => __('Your new email address has been verified.'),
        ]);

        return to_route('settings.edit');
    }
}
