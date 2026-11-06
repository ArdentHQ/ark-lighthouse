<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\WebhookEvent;
use ArkEcosystem\Crypto\Networks\Mainnet;
use ArkEcosystem\Crypto\Networks\Testnet;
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
     * The network field carries the chain id the transaction was sent on, so a
     * payload from any other chain is refused before anything is stored.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'event' => ['required', Rule::enum(WebhookEvent::class)],
            'data.network' => ['required', 'integer', Rule::in([new Mainnet()->chainId(), new Testnet()->chainId()])],
            'data.senderPublicKey' => ['required', 'string', 'regex:/^0[23][0-9a-f]{64}$/i'],
            'data.asset.delegate.username' => [
                Rule::requiredIf($this->event() === WebhookEvent::DelegateRegistered),
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * Only called once authorized, which rejects any unknown event.
     */
    public function event(): WebhookEvent
    {
        return WebhookEvent::from($this->string('event')->value());
    }
}
