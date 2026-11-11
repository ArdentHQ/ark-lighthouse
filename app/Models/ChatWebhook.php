<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChatApp;
use Database\Factories\ChatWebhookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property ChatApp $app
 * @property bool $enabled
 * @property array<string, string>|null $destination
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['app', 'enabled', 'destination'])]
#[Hidden(['destination'])]
class ChatWebhook extends Model
{
    /** @use HasFactory<ChatWebhookFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'app' => ChatApp::class,
            'enabled' => 'boolean',
            'destination' => 'encrypted:array',
        ];
    }
}
