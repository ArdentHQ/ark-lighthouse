<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Delegate;
use App\Networks\Network;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureDelegateIsClaimable
{
    public function __construct(private readonly Network $network) {}

    /**
     * Send visitors back to the delegate list when the delegate resigned, since
     * resignation is permanent and a resigned delegate cannot be claimed.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $delegate = $request->route('delegate');

        if ($delegate instanceof Delegate && $delegate->is_resigned) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Resigned :delegates cannot be claimed.', ['delegates' => $this->network->delegatePluralTerm()])]);

            return to_route('home');
        }

        return $next($request);
    }
}
