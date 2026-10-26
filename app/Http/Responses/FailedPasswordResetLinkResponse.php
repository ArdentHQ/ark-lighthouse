<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Http\Responses\FailedPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

class FailedPasswordResetLinkResponse extends FailedPasswordResetLinkRequestResponse
{
    /**
     * Respond to an unknown email exactly like a sent link, so the form
     * cannot be used to discover which emails have an account.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($this->status === Password::INVALID_USER) {
            return app(SuccessfulPasswordResetLinkRequestResponse::class, ['status' => Password::RESET_LINK_SENT])
                ->toResponse($request);
        }

        return parent::toResponse($request);
    }
}
