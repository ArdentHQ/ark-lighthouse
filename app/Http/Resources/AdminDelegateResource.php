<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

class AdminDelegateResource extends DelegateResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{username: string|null, address: string, rank: int|null, status: string, explorer_url: string, is_claimed: bool, is_notified: bool, email: string|null, last_seen: string|null, last_contacted: string|null, observed_version: string|null}
     */
    public function toArray(Request $request): array
    {
        $firstClaimer = $this->firstClaimer();

        return [
            ...parent::toArray($request),
            'is_notified' => $this->is_notified,
            'email' => $firstClaimer?->email,
            'last_seen' => $firstClaimer?->last_login_at?->diffForHumans(),
            'last_contacted' => $this->last_notified_at?->diffForHumans(),
            'observed_version' => $this->observed_version,
        ];
    }
}
