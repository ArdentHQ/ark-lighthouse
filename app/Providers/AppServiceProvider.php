<?php

namespace App\Providers;

use App\Enums\UserPermission;
use App\Models\User;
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
        $classes = config()->array('networks.classes');

        $profiles = array_filter(
            array_keys($classes),
            fn (string $name): bool => is_file(config_path("networks/{$name}.php")),
        );

        if (! in_array($profile, $profiles, true)) {
            $available = implode(', ', $profiles) ?: 'none';

            throw new InvalidArgumentException(
                sprintf('Unknown network profile [%s]. Available profiles: %s.', $profile, $available),
            );
        }

        $networkClass = $classes[$profile];

        if (! is_string($networkClass) || ! is_subclass_of($networkClass, Network::class)) {
            throw new InvalidArgumentException(
                sprintf(
                    'The network class [%s] for profile [%s] must implement [%s].',
                    is_string($networkClass) ? $networkClass : get_debug_type($networkClass),
                    $profile,
                    Network::class,
                ),
            );
        }

        $this->app->bind(Network::class, $networkClass);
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
