<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DelegateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
}
