<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Release;
use JsonSerializable;

readonly class ReleaseStatusCounts implements JsonSerializable
{
    private function __construct(
        private int $all,
        private int $published,
        private int $draft,
    ) {}

    public static function current(): self
    {
        return new self(
            all: Release::query()->count(),
            published: Release::query()->published()->count(),
            draft: Release::query()->draft()->count(),
        );
    }

    /**
     * @return array{all: int, published: int, draft: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'all' => $this->all,
            'published' => $this->published,
            'draft' => $this->draft,
        ];
    }
}
