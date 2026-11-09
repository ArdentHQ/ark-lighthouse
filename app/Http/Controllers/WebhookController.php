<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Delegates\UnclaimResignedDelegates;
use App\Enums\WebhookEvent;
use App\Http\Requests\WebhookRequest;
use App\Models\Delegate;
use App\Networks\Network;
use Illuminate\Http\Response;

class WebhookController extends Controller
{
    /**
     * Apply a delegate registration or resignation pushed by Core, so the
     * delegate list changes without waiting for the next scheduled sync.
     */
    public function __invoke(WebhookRequest $request, UnclaimResignedDelegates $unclaimResignedDelegates, Network $network): Response
    {
        $publicKey = $request->string('data.senderPublicKey')->lower()->value();

        match ($request->event()) {
            WebhookEvent::DelegateRegistered => Delegate::query()->updateOrCreate(
                ['address' => $network->address()->fromPublicKey($publicKey, $request->integer('data.network'))],
                ['username' => $request->string('data.asset.delegate.username')->value(), 'public_key' => $publicKey],
            ),
            WebhookEvent::DelegateResigned => $this->resign($publicKey, $unclaimResignedDelegates),
        };

        return response()->noContent();
    }

    /**
     * A resignation for a delegate not stored yet is left to the scheduled
     * sync, since the payload carries no username to create it with.
     */
    private function resign(string $publicKey, UnclaimResignedDelegates $unclaimResignedDelegates): void
    {
        Delegate::query()->where('public_key', $publicKey)->update(['is_resigned' => true]);

        $unclaimResignedDelegates->handle();
    }
}
