<?php

declare(strict_types=1);

namespace App\Data;

use App\Http\Resources\AdminDelegateResource;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Database\Eloquent\Collection;
use JsonSerializable;

readonly class AwaitingConfirmation implements JsonSerializable
{
    private const int PREVIEW_LIMIT = 4;

    /**
     * @param  Collection<int, Delegate>  $delegates
     */
    private function __construct(
        private Collection $delegates,
        private int $total,
        private int $unclaimed,
    ) {}

    /**
     * Preview the top ranked active delegates that have not confirmed
     * upgrading to the release.
     */
    public static function current(Release $release): self
    {
        $awaiting = fn () => Delegate::query()->active()->notUpgradedTo($release);

        return new self(
            delegates: $awaiting()->with('users')->withNotificationSummary($release)->withConfirmationSummary($release)->orderBy('rank')->limit(self::PREVIEW_LIMIT)->get(),
            total: $awaiting()->count(),
            unclaimed: $awaiting()->unclaimed()->count(),
        );
    }

    /**
     * @return array{delegates: array<int, array<string, mixed>>, total: int, unclaimed: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'delegates' => AdminDelegateResource::collection($this->delegates)->resolve(),
            'total' => $this->total,
            'unclaimed' => $this->unclaimed,
        ];
    }
}
