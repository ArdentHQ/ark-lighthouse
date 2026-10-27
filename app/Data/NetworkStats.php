<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\Peer;
use App\Models\Release;
use JsonSerializable;

readonly class NetworkStats implements JsonSerializable
{
    private function __construct(
        private int $activeTotal,
        private int $claimedActive,
        private int $peers,
        private int $peersOnLatestVersion,
        private string $latestVersion,
    ) {}

    /**
     * Count the claimed active delegates and the network peers running the release.
     */
    public static function current(Release $release): self
    {
        return new self(
            activeTotal: Delegate::activeCount(),
            claimedActive: Delegate::query()->active()->claimed()->count(),
            peers: Peer::query()->count(),
            peersOnLatestVersion: Peer::query()->where('version', $release->version)->count(),
            latestVersion: $release->version,
        );
    }

    /**
     * @return array{
     *     activeTotal: int,
     *     claimedActive: int,
     *     peers: int,
     *     peersOnLatestVersion: int,
     *     latestVersion: string,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'activeTotal' => $this->activeTotal,
            'claimedActive' => $this->claimedActive,
            'peers' => $this->peers,
            'peersOnLatestVersion' => $this->peersOnLatestVersion,
            'latestVersion' => $this->latestVersion,
        ];
    }
}
