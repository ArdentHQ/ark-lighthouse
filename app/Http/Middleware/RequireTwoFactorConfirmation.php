<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactorConfirmation
{
    private const string SESSION_KEY = 'auth.two_factor_confirmed_at';

    private const int TIMEOUT_SECONDS = 15 * 60;

    /**
     * Ask users with two-factor authentication enabled for a fresh code
     * before they change sensitive account settings.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || self::isConfirmed($request)) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['message' => __('Two-factor confirmation required.')], 423);
        }

        throw ValidationException::withMessages([
            'two_factor' => __('Enter a code from your authenticator app to continue.'),
        ]);
    }

    /**
     * Whether the user can change sensitive settings without entering a new code.
     */
    public static function isConfirmed(Request $request): bool
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasEnabledTwoFactorAuthentication()) {
            return true;
        }

        $confirmedAt = (int) $request->session()->get(self::SESSION_KEY, 0);

        return now()->unix() - $confirmedAt < self::TIMEOUT_SECONDS;
    }

    /**
     * Remember that the user just proved they hold their authenticator.
     */
    public static function markConfirmed(Request $request): void
    {
        $request->session()->put(self::SESSION_KEY, now()->unix());
    }
}
