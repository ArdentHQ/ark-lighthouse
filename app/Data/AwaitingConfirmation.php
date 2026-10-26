<?php

declare(strict_types=1);

namespace App\Data;

use App\Http\Resources\AwaitingConfirmationDelegateResource;
use App\Models\Delegate;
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
     * Preview the top ranked active delegates that have not confirmed the
     * latest release. Release confirmations and claims are not stored yet,
     * so every active delegate is awaiting confirmation and unclaimed.
     */
    public static function current(): self
    {
        $total = Delegate::query()->active()->count();

        return new self(
            delegates: Delegate::query()->active()->orderBy('rank')->limit(self::PREVIEW_LIMIT)->get(),
            total: $total,
            unclaimed: $total,
        );
    }

    /**
     * @return array{delegates: array<int, array<string, mixed>>, total: int, unclaimed: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'delegates' => AwaitingConfirmationDelegateResource::collection($this->delegates)->resolve(),
            'total' => $this->total,
            'unclaimed' => $this->unclaimed,
        ];
    }
}
