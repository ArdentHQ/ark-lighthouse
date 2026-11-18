<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class ProtectTwoFactorManagement
{
    /**
     * Fortify routes that read or change an enabled two-factor setup.
     */
    private const array ROUTES = [
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
    ];

    public function __construct(private RequireTwoFactorConfirmation $requireTwoFactorConfirmation) {}

    /**
     * Ask for a fresh two-factor code on Fortify's two-factor management
     * routes, which otherwise only require a signed in user. Fortify's own
     * disable route is closed so disabling always goes through the settings
     * route that asks for a code.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->routeIs('two-factor.disable'), 404);

        if (! $request->routeIs(...self::ROUTES)) {
            return $next($request);
        }

        return $this->requireTwoFactorConfirmation->handle($request, $next);
    }
}
