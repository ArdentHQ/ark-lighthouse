<?php

namespace App\Models;

use App\Enums\NotificationKind;
use App\Enums\ReleaseType;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use Carbon\CarbonInterval;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $pending_email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property UserRole $role
 * @property Carbon|null $last_login_at
 * @property bool $notify_milestone_reminders
 * @property bool $notify_releases
 * @property bool $notify_missed_blocks
 * @property bool $notify_active_set_changes
 * @property bool $notify_by_email
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The optional notifications a user can turn on or off. Mandatory
     * releases are always sent, so they have no preference.
     *
     * @var list<string>
     */
    public const array NOTIFICATION_PREFERENCES = [
        'notify_releases',
        'notify_milestone_reminders',
        'notify_missed_blocks',
        'notify_active_set_changes',
    ];

    /**
     * Each change mails the new address, so the limit applies whether or not it gets verified.
     */
    public const int EMAIL_CHANGES_PER_WEEK = 3;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::User->value,
        'notify_milestone_reminders' => true,
        'notify_releases' => true,
        'notify_missed_blocks' => false,
        'notify_active_set_changes' => true,
        'notify_by_email' => true,
    ];

    /**
     * The delegates the user proved ownership of.
     *
     * @return BelongsToMany<Delegate, $this>
     */
    public function delegates(): BelongsToMany
    {
        return $this->belongsToMany(Delegate::class)->withTimestamps();
    }

    /**
     * The delegate the user claimed most recently.
     */
    public function latestClaimedDelegate(): ?Delegate
    {
        return $this->delegates()->latest('delegate_user.created_at')->first();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function receivingReleaseEmails(Builder $query, Release $release): void
    {
        $query
            ->whereNotNull('email_verified_at')
            ->when($release->type === ReleaseType::Regular, fn (Builder $query) => $query->where('notify_releases', true))
            ->withUnresignedDelegate();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withUnresignedDelegate(Builder $query): void
    {
        $query->whereHas('delegates', fn (Builder $query) => $query->where('is_resigned', false));
    }

    /**
     * Match verified users that have not turned the kind of notification off.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function receivingNotificationsOf(Builder $query, NotificationKind $kind): void
    {
        $query
            ->whereNotNull('email_verified_at')
            ->when($kind->preference(), fn (Builder $query, string $preference) => $query->where($preference, true));
    }

    /**
     * The notifications listed in the user's notification center, newest first.
     *
     * @return MorphMany<DatabaseNotification, $this>
     */
    public function centerNotifications(): MorphMany
    {
        return $this->notifications()->whereIn('type', NotificationKind::values());
    }

    /**
     * @return HasMany<ChatWebhook, $this>
     */
    public function chatWebhooks(): HasMany
    {
        return $this->hasMany(ChatWebhook::class);
    }

    /**
     * @return list<string>
     */
    public function chatWebhookChannels(): array
    {
        return array_values($this->enabledChatWebhooks()
            ->map(fn (ChatWebhook $webhook): string => $webhook->app->channel())
            ->all());
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function routeNotificationForChatWebhook(): array
    {
        return $this->enabledChatWebhooks()
            ->mapWithKeys(fn (ChatWebhook $webhook): array => [$webhook->app->value => $webhook->destination])
            ->all();
    }

    /**
     * @return Collection<int, ChatWebhook>
     */
    private function enabledChatWebhooks(): Collection
    {
        return $this->chatWebhooks->filter(fn (ChatWebhook $webhook): bool => $webhook->enabled);
    }

    public function canManageNotifications(): bool
    {
        return $this->hasPermission(UserPermission::AccessAdmin) || self::query()->whereKey($this->id)->withUnresignedDelegate()->exists();
    }

    /**
     * Determine if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Determine if the user's role grants the given permission.
     */
    public function hasPermission(UserPermission $permission): bool
    {
        return $this->role->hasPermission($permission);
    }

    public function hasReachedEmailChangeLimit(): bool
    {
        return RateLimiter::tooManyAttempts($this->emailChangeLimiterKey(), self::EMAIL_CHANGES_PER_WEEK);
    }

    /**
     * Seconds until the user can change their email again.
     */
    public function emailChangeAvailableIn(): int
    {
        return RateLimiter::availableIn($this->emailChangeLimiterKey());
    }

    public function recordEmailChange(): void
    {
        RateLimiter::hit($this->emailChangeLimiterKey(), (int) CarbonInterval::week()->totalSeconds);
    }

    private function emailChangeLimiterKey(): string
    {
        return 'email-changes:'.$this->id;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'last_login_at' => 'datetime',
            'notify_milestone_reminders' => 'boolean',
            'notify_releases' => 'boolean',
            'notify_missed_blocks' => 'boolean',
            'notify_active_set_changes' => 'boolean',
            'notify_by_email' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
