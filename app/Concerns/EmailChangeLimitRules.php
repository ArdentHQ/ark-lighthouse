<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\User;
use Closure;
use Illuminate\Validation\Validator;

trait EmailChangeLimitRules
{
    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if (! $user instanceof User || ! $user->hasReachedEmailChangeLimit()) {
                    return;
                }

                $validator->errors()->add('email', __('You can change your email address :count times a week. Try again :time.', [
                    'count' => User::EMAIL_CHANGES_PER_WEEK,
                    'time' => now()->addSeconds($user->emailChangeAvailableIn())->diffForHumans(),
                ]));
            },
        ];
    }
}
