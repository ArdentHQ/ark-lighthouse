<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Delegate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Delegate
 */
class ClaimedDelegateResource extends JsonResource
{
    /**
     * Transform the resource into an array. Expects the query to load the
     * `confirmed_version` of the newest published release the delegate
     * confirmed upgrading to.
     *
     * @return array{username: string|null, address: string, rank: int|null, status: string, explorer_url: string, confirmed_version: string|null}
     */
    public function toArray(Request $request): array
    {
        /** @var string|null $confirmedVersion */
        $confirmedVersion = $this->getAttribute('confirmed_version');

        return [
            'username' => $this->username,
            'address' => $this->address,
            'rank' => $this->rank,
            'status' => $this->status()->value,
            'explorer_url' => config()->string('services.ark.explorer_url').'/addresses/'.$this->address,
            'confirmed_version' => $confirmedVersion,
        ];
    }
}
