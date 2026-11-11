<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

class UserDelegateResource extends DelegateResource
{
    /**
     * Transform the resource into an array. Expects the query to load an
     * `is_claimed_by_user` exists flag for the logged in user.
     *
     * @return array{username: string|null, address: string, rank: int|null, status: string, explorer_url: string, is_claimed: bool, is_claimed_by_user: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'is_claimed_by_user' => (bool) $this->getAttribute('is_claimed_by_user'),
        ];
    }
}
