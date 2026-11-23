<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

final readonly class ChatMessage
{
    public function __construct(
        public string $title,
        public string $body,
    ) {}
}
