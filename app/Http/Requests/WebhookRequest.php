<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\WebhookEvent;
use App\Networks\Network;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebhookRequest extends FormRequest
{
    /**
     * Core only sends the first half of the token it returned on registration
     * as the Authorization header, so only that half can be compared.
     */
    public function authorize(): bool
    {
        $token = WebhookEvent::tryFrom($this->string('event')->value())?->token() ?? '';

        if ($token === '') {
            return false;
        }

        return hash_equals(substr($token, 0, 32), (string) $this->header('Authorization'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'event' => ['required', Rule::enum(WebhookEvent::class)],
            ...match ($this->event()) {
                WebhookEvent::DelegateRegistered, WebhookEvent::DelegateResigned => $this->transactionRules(),
                WebhookEvent::RoundCreated => $this->roundRules(),
                WebhookEvent::BlockMissed => $this->missedBlockRules(),
            },
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function transactionRules(): array
    {
        return [
            'data.network' => ['required', 'integer', Rule::in(app(Network::class)->address()->webhookNetworks())],
            'data.senderPublicKey' => ['required', 'string', 'regex:'.app(Network::class)->signer()->publicKeyPattern()],
            'data.asset.delegate.username' => [
                Rule::requiredIf($this->event() === WebhookEvent::DelegateRegistered),
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * A new round carries the wallet of every delegate forging in it.
     *
     * @return array<string, array<mixed>>
     */
    private function roundRules(): array
    {
        return [
            'data' => ['required', 'list'],
            'data.*.address' => ['required', 'string', 'distinct'],
            'data.*.attributes.attributes.delegate.voteBalance' => ['required', 'string', 'regex:/^\d+$/'],
            'data.*.attributes.attributes.delegate.round' => ['required', 'integer'],
            'data.*.attributes.attributes.delegate.lastBlock.height' => ['nullable', 'integer'],
        ];
    }

    /**
     * A missed block names the delegate that was due to forge it.
     *
     * @return array<string, array<mixed>>
     */
    private function missedBlockRules(): array
    {
        return [
            'data.delegate.publicKey' => ['required', 'string', 'regex:'.app(Network::class)->signer()->publicKeyPattern()],
            'data.height' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Only called once authorized, which rejects any unknown event.
     */
    public function event(): WebhookEvent
    {
        return WebhookEvent::from($this->string('event')->value());
    }

    /**
     * The round the delegates of a new round are forging in.
     */
    public function round(): int
    {
        return $this->integer('data.0.attributes.attributes.delegate.round');
    }

    /**
     * The addresses of the delegates forging in a new round, by most vote
     * balance first.
     *
     * @return list<string>
     */
    public function roundDelegates(): array
    {
        /** @var list<array{address: string, attributes: array{attributes: array{delegate: array{voteBalance: string}}}}> $wallets */
        $wallets = $this->validated('data');

        usort($wallets, fn (array $first, array $second): int => (int) $second['attributes']['attributes']['delegate']['voteBalance'] <=> (int) $first['attributes']['attributes']['delegate']['voteBalance']);

        return array_column($wallets, 'address');
    }

    /**
     * The height of the last block each delegate of a new round forged, keyed
     * by address, or null for a delegate that never forged.
     *
     * @return array<string, int|null>
     */
    public function lastForgedHeights(): array
    {
        /** @var list<array{address: string, attributes: array{attributes: array{delegate: array{lastBlock?: array{height?: int|null}}}}}> $wallets */
        $wallets = $this->validated('data');

        return array_combine(
            array_column($wallets, 'address'),
            array_map(fn (array $wallet): ?int => $wallet['attributes']['attributes']['delegate']['lastBlock']['height'] ?? null, $wallets),
        );
    }
}
