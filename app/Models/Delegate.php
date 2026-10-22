<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DelegateStatus;
use Database\Factories\DelegateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $username
 * @property string $address
 * @property string $public_key
 * @property int|null $rank
 * @property bool $is_resigned
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['username', 'address', 'public_key', 'rank', 'is_resigned'])]
class Delegate extends Model
{
    /** @use HasFactory<DelegateFactory> */
    use HasFactory;

    public const string ACTIVE_COUNT_CACHE_KEY = 'delegates.active_count';

    /**
     * The number of top ranked delegates that are actively forging on the network.
     */
    public static function activeCount(): int
    {
        return (int) Cache::memo()->get(self::ACTIVE_COUNT_CACHE_KEY, 0);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'is_resigned' => 'boolean',
        ];
    }

    /**
     * Whether the delegate is forging, waiting outside the active set, or resigned.
     */
    public function status(): DelegateStatus
    {
        return match (true) {
            $this->is_resigned => DelegateStatus::Resigned,
            $this->rank !== null && $this->rank <= self::activeCount() => DelegateStatus::Active,
            default => DelegateStatus::Standby,
        };
    }
}
