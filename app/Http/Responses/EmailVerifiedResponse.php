<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class EmailVerifiedResponse implements VerifyEmailResponse
{
    /**
     * Finish the claim flow on the delegate the user claimed last, where step 3 shows the confirmation.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        /** @var User $user */
        $user = $request->user();

        $delegate = $user->delegates()->latest('delegate_user.created_at')->first();

        if ($delegate === null) {
            return redirect()->intended(Fortify::redirects('email-verification').'?verified=1');
        }

        return to_route('delegates.claim.show', $delegate);
    }
}
