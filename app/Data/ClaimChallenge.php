<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;

/**
 * A one-time message the delegate owner signs to prove control of the address.
 * Challenges live in the session so a signature only verifies in the browser
 * that requested the message.
 */
readonly class ClaimChallenge
{
    public const int LIFETIME_MINUTES = 30;

    private function __construct(
        public string $message,
        public CarbonImmutable $expiresAt,
        public ?string $signature = null,
    ) {}

    /**
     * Get the delegate's pending challenge, issuing a new one when none is valid.
     */
    public static function current(Session $session, Delegate $delegate): self
    {
        $challenge = self::find($session, $delegate);

        if ($challenge === null || $challenge->isExpired()) {
            return self::issue($session, $delegate);
        }

        return $challenge;
    }

    /**
     * Issue a fresh challenge for the delegate, replacing any previous one.
     */
    public static function issue(Session $session, Delegate $delegate): self
    {
        $issuedAt = CarbonImmutable::now();

        $challenge = new self(
            message: sprintf(
                '%s:%s:%s:%d',
                config()->string('services.ark.claim_message_prefix'),
                $delegate->username,
                $delegate->address,
                $issuedAt->getTimestamp(),
            ),
            expiresAt: $issuedAt->addMinutes(self::LIFETIME_MINUTES),
        );

        $session->put(self::sessionKey($delegate), [
            'message' => $challenge->message,
            'expires_at' => $challenge->expiresAt->getTimestamp(),
        ]);

        return $challenge;
    }

    /**
     * Get the delegate's stored challenge, whether or not it has expired.
     */
    public static function find(Session $session, Delegate $delegate): ?self
    {
        /** @var array{message: string, expires_at: int, signature?: string}|null $stored */
        $stored = $session->get(self::sessionKey($delegate));

        if ($stored === null) {
            return null;
        }

        return new self(
            message: $stored['message'],
            expiresAt: CarbonImmutable::createFromTimestamp($stored['expires_at']),
            signature: $stored['signature'] ?? null,
        );
    }

    /**
     * Remember the signature that proved ownership so the next step can verify it again.
     */
    public function markAsVerified(Session $session, Delegate $delegate, string $signature): self
    {
        $session->put(self::sessionKey($delegate).'.signature', $signature);

        return new self($this->message, $this->expiresAt, $signature);
    }

    /**
     * Drop the delegate's challenge so its signature can't be used again.
     */
    public static function forget(Session $session, Delegate $delegate): void
    {
        $session->forget(self::sessionKey($delegate));
    }

    public function isVerified(): bool
    {
        return $this->signature !== null;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt->isPast();
    }

    /**
     * The challenge as the claim step renders it, without the signature.
     *
     * @return array{message: string, expiresAt: string, isVerified: bool}
     */
    public function toArray(): array
    {
        return [
            'message' => $this->message,
            'expiresAt' => $this->expiresAt->toIso8601String(),
            'isVerified' => $this->isVerified(),
        ];
    }

    private static function sessionKey(Delegate $delegate): string
    {
        return 'claim.challenges.'.$delegate->id;
    }
}
