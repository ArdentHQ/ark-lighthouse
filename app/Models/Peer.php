<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PeerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ip
 * @property int $port
 * @property string $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['ip', 'port', 'version'])]
class Peer extends Model
{
    /** @use HasFactory<PeerFactory> */
    use HasFactory;

    /**
     * Both counts come from one query, so a peer sync landing between two
     * separate counts cannot skew them against each other.
     *
     * @return array{peers: int, upgraded: int}
     */
    public static function countOnVersion(string $version): array
    {
        /** @var object{peers: int|string, upgraded: int|string} $counts */
        $counts = self::query()
            ->selectRaw('count(*) as peers')
            ->selectRaw('count(case when version = ? then 1 end) as upgraded', [$version])
            ->toBase()
            ->first();

        return [
            'peers' => (int) $counts->peers,
            'upgraded' => (int) $counts->upgraded,
        ];
    }
}
