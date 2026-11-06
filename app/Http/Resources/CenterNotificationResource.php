<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\NotificationKind;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * @mixin DatabaseNotification
 */
class CenterNotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{id: string, kind: string, title: string, message: string, is_read: bool, created_at: string}
     */
    public function toArray(Request $request): array
    {
        $kind = NotificationKind::from($this->type);

        return [
            'id' => $this->id,
            'kind' => $kind->value,
            'title' => $kind->title(),
            'message' => (string) ($this->data['message'] ?? ''),
            'is_read' => $this->read_at !== null,
            'created_at' => $this->created_at?->toIso8601String() ?? '',
        ];
    }
}
