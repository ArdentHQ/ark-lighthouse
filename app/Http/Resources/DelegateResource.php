<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Delegate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Delegate
 */
class DelegateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{username: string|null, address: string, rank: int|null, status: string, explorer_url: string, is_claimed: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            'username' => $this->username,
            'address' => $this->address,
            'rank' => $this->rank,
            'status' => $this->status()->value,
            'explorer_url' => config()->string('services.ark.explorer_url').'/addresses/'.$this->address,
            'is_claimed' => $this->isClaimed(),
        ];
    }
}
