<?php

declare(strict_types=1);

namespace App\Notifications\Contracts;

use App\Notifications\Messages\ChatMessage;

interface SendsChatMessage
{
    public function toChatMessage(object $notifiable): ChatMessage;
}
