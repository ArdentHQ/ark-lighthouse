<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectUnverifiedUsers
{
    /**
     * Keep signed in users without a verified email on the verify step of
     * their latest claim, or on the verification prompt when they have no
     * delegate, until they open a link that confirms their email. Settings
     * stays open so they can fix a mistyped email.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->hasVerifiedEmail() || ! $this->isPageVisit($request)) {
            return $next($request);
        }

        if ($request->routeIs('verification.verify', 'pending-email.verify', 'settings.edit')) {
            return $next($request);
        }

        $delegate = $user->latestClaimedDelegate();

        if ($delegate === null) {
            return $request->routeIs('verification.notice') ? $next($request) : to_route('verification.notice');
        }

        if ($request->routeIs('delegates.claim.show') && $delegate->is($request->route('delegate'))) {
            return $next($request);
        }

        return to_route('delegates.claim.show', $delegate);
    }

    /**
     * Whether the request loads a page, as opposed to a form submission or a
     * JSON request made from the page that is already open.
     */
    private function isPageVisit(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        return $request->hasHeader('X-Inertia') || ! $request->expectsJson();
    }
}
