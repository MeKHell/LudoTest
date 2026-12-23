<?php

namespace App\Models;

use App\Notifications\AdminForcedPasswordReset;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @mixin IdeHelperUser
 */
class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'lang',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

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
            'two_factor_confirmed_at' => 'datetime',
            'suspended_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * The roles that belong to the user.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Check if the user has a specific role.
     */
    public function hasRole(string $role): bool
    {
        return $this->roles->contains('slug', $role);
    }

    /**
     * Check if the user is an admin or a super-admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin') || $this->hasRole('super-admin');
    }

    /**
     * Check if the user is a super-admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }

    /**
     * An admin may manage another account, except their own and except a super-admin when they are not one.
     */
    public function canManageAccount(User $target): bool
    {
        if ($this->is($target) || ! $this->isAdmin()) {
            return false;
        }

        return ! $target->isSuperAdmin() || $this->isSuperAdmin();
    }

    /**
     * True when this user is the only account that still holds the super-admin role.
     */
    public function isLastSuperAdmin(): bool
    {
        if (! $this->isSuperAdmin()) {
            return false;
        }

        return User::query()
            ->whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))
            ->count() <= 1;
    }

    public function speaks(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'lang', 'code');
    }

    public function vote(): HasMany
    {
        return $this->hasMany(Answer::class, 'user_id', 'id');
    }

    public function libraryEntries(): HasMany
    {
        return $this->hasMany(LibraryEntry::class);
    }

    public function registrationTokens(): HasMany
    {
        return $this->hasMany(RegistrationToken::class);
    }

    /**
     * Send the password reset notification, using the administrator wording when a reset is required.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $locale = $this->lang ?: config('app.locale');

        if ($this->must_change_password) {
            $this->notify((new AdminForcedPasswordReset($token))->locale($locale));

            return;
        }

        $this->notify((new ResetPasswordNotification($token))->locale($locale));
    }
}
