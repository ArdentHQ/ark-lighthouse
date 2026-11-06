<?php

declare(strict_types=1);

namespace App\Enums;

enum WebhookEvent: string
{
    case DelegateRegistered = 'delegate.registered';
    case DelegateResigned = 'delegate.resigned';

    /**
     * The token Core returned when the webhook for this event was registered.
     */
    public function token(): string
    {
        return (string) config(match ($this) {
            self::DelegateRegistered => 'services.ark.webhook_tokens.delegate_registered',
            self::DelegateResigned => 'services.ark.webhook_tokens.delegate_resigned',
        });
    }
}
