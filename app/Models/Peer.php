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
}
