<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

class AwaitingConfirmationDelegateResource extends DelegateResource
{
    /**
     * Transform the resource into an array. Release notifications are not
     * sent yet, so no delegate has been notified.
     *
     * @return array{username: string, address: string, rank: int|null, status: string, explorer_url: string, is_claimed: bool, is_notified: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'is_notified' => false,
        ];
    }
}
