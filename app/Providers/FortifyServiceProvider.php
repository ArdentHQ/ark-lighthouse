<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\EmailVerifiedResponse;
use App\Http\Responses\FailedPasswordResetLinkResponse;
use App\Http\Responses\PasswordUpdatedResponse;
use App\Mail\ResetPassword as ResetPasswordMail;
use App\Mail\VerifyEmailAddress;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\PasswordResetResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, FailedPasswordResetLinkResponse::class);
        $this->app->bind(PasswordResetResponse::class, PasswordUpdatedResponse::class);
        $this->app->bind(VerifyEmailResponse::class, EmailVerifiedResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureVerificationMail();
        $this->configurePasswordResetMail();
    }

    private function configureVerificationMail(): void
    {
        VerifyEmail::toMailUsing(
            fn (MustVerifyEmail $notifiable, string $url): VerifyEmailAddress => new VerifyEmailAddress($url)->to($notifiable->getEmailForVerification()),
        );
    }

    private function configurePasswordResetMail(): void
    {
        ResetPassword::toMailUsing(function (CanResetPassword $notifiable, string $token): ResetPasswordMail {
            $email = $notifiable->getEmailForPasswordReset();

            return new ResetPasswordMail(route('password.reset', ['token' => $token, 'email' => $email]))->to($email);
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'status' => $request->session()->get('status'),
            'isLinkValid' => $this->isResetLinkValid($request),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn () => to_route('settings.edit'));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => to_route('settings.edit'));
    }

    /**
     * Whether the reset link's token still exists and has not expired for its email.
     */
    private function isResetLinkValid(Request $request): bool
    {
        $broker = PasswordBroker::broker(config('fortify.passwords'));
        $user = $request->filled('email') ? $broker->getUser(['email' => $request->string('email')->toString()]) : null;

        return $user instanceof CanResetPassword
            && $broker->tokenExists($user, (string) $request->route('token'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('two-factor-code', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            return [
                Limit::perMinute(5)->by('minute:'.$userId),
                Limit::perHour(30)->by('hour:'.$userId),
            ];
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)
                ->by($throttleKey)
                ->response($this->loginLockoutResponse(...));
        });
    }

    /**
     * Send locked out users back to the login form with a toast instead of a 429 page.
     *
     * @param  array<string, int>  $headers
     */
    private function loginLockoutResponse(Request $request, array $headers): RedirectResponse
    {
        $minutes = max(1, (int) ceil($headers['Retry-After'] / 60));

        Inertia::flash('toast', [
            'type' => 'error',
            'title' => __('Too many login attempts'),
            'message' => trans_choice('Please try again in :count minute.|Please try again in :count minutes.', $minutes),
        ]);

        return back()->withInput($request->only(Fortify::username()));
    }
}
