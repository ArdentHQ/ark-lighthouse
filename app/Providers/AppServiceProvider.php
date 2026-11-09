<?php

namespace App\Providers;

use App\Enums\UserPermission;
use App\Models\User;
use App\Networks\CoreNetwork;
use App\Networks\Network;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Once;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $profile = config()->string('networks.profile');

        if (! is_file(config_path("networks/{$profile}.php"))) {
            $available = array_map(
                fn (string $path): string => basename($path, '.php'),
                glob(config_path('networks/*.php')) ?: [],
            );

            throw new InvalidArgumentException(
                sprintf('Unknown network profile [%s]. Available profiles: %s.', $profile, implode(', ', $available)),
            );
        }

        $this->app->bind(Network::class, CoreNetwork::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGates();
        $this->configureQueue();
    }

    /**
     * Register a gate for each user permission so it can be checked with `can`.
     */
    protected function configureGates(): void
    {
        foreach (UserPermission::cases() as $permission) {
            Gate::define(
                $permission->value,
                fn (User $user): bool => $user->hasPermission($permission),
            );
        }
    }

    /**
     * Workers run for good, so values memoized with `once()` are cleared
     * before each job instead of lasting the life of the worker.
     */
    protected function configureQueue(): void
    {
        Queue::looping(Once::flush(...));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
