<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\NewsPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NewsPost
 */
class NewsPostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{title: string|null, body: string, url: string, image_url: string|null, reading_minutes: int|null, published_at: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'image_url' => $this->image_url,
            'reading_minutes' => $this->reading_minutes,
            'published_at' => $this->published_at->toIso8601String(),
        ];
    }
}
