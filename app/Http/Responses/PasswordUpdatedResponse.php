<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\PasswordResetResponse;
use Symfony\Component\HttpFoundation\Response;

class PasswordUpdatedResponse implements PasswordResetResponse
{
    public function __construct(private readonly string $status) {}

    /**
     * Return to the reset page, which shows the confirmation in place.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['message' => trans($this->status)]);
        }

        return back()->with('status', trans($this->status));
    }
}
