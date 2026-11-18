<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Http\Middleware\RequireTwoFactorConfirmation;
use Illuminate\Http\Request;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;

readonly class ConfirmTwoFactorAfterSetup
{
    public function __construct(private Request $request) {}

    /**
     * Count the code entered to finish setup as a fresh confirmation, so the
     * recovery codes shown right after setup don't ask for another one.
     */
    public function handle(TwoFactorAuthenticationConfirmed $event): void
    {
        RequireTwoFactorConfirmation::markConfirmed($this->request);
    }
}
