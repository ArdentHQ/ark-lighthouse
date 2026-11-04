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
}
