<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class PasswordResetLinkSentResponse implements SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(private readonly string $status) {}

    /**
     * Keep the submitted email so the page can tell the user where the link went.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['message' => trans($this->status)]);
        }

        return back()
            ->withInput($request->only(Fortify::email()))
            ->with('status', trans($this->status));
    }
}
