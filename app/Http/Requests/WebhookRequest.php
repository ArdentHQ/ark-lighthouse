<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\WebhookEvent;
use ArkEcosystem\Crypto\Networks\AbstractNetwork;
use ArkEcosystem\Crypto\Networks\Devnet;
use ArkEcosystem\Crypto\Networks\Mainnet;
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
            },
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function transactionRules(): array
    {
        return [
            'data.network' => ['required', 'integer', Rule::in([new Mainnet()->pubKeyHash(), new Devnet()->pubKeyHash()])],
            'data.senderPublicKey' => ['required', 'string', 'regex:/^0[23][0-9a-f]{64}$/i'],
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
     * The network the transaction was sent on, which sets the version byte of
     * the addresses derived for it.
     */
    public function network(): AbstractNetwork
    {
        return $this->integer('data.network') === new Devnet()->pubKeyHash() ? new Devnet : new Mainnet;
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
}
