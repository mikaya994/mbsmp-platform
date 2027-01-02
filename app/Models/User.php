<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_BUSINESS_ADMIN = 'business_admin';
    public const ROLE_STAFF = 'staff';

    protected $fillable = [
        'name', 'email', 'username', 'phone', 'password', 'role',
        'business_id', 'status', 'must_change_password', 'locale', 'is_demo',
        'last_login_at', 'blocked_at', 'blocked_by', 'block_reason',
        'suspended_at', 'suspended_by', 'suspend_reason',
        'disabled_at', 'disabled_by', 'disable_reason', 'session_revoked_at',
        'password_reset_requested_at', 'password_reset_requested_by',
    ];

    protected $hidden = ['password', 'remember_token', 'password_plain'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'must_change_password' => 'boolean',
        'is_demo' => 'boolean',
        'last_login_at' => 'datetime',
        'blocked_at' => 'datetime',
        'suspended_at' => 'datetime',
        'disabled_at' => 'datetime',
        'session_revoked_at' => 'datetime',
        'password_reset_requested_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function assignedJobs(): HasMany
    {
        return $this->hasMany(Job::class, 'assigned_to');
    }

    /**
     * Store the bcrypt hash and a Super Admin-only encrypted copy of the current
     * password so the platform owner can view and hand credentials to users.
     */
    public function setPlainPassword(string $plain): void
    {
        $this->attributes['password'] = Hash::make($plain);
        $this->attributes['password_plain'] = Crypt::encryptString($plain);
    }

    /** Decrypted current password for the Super Admin dashboard (null when unknown/undecryptable). */
    public function plainPassword(): ?string
    {
        $raw = $this->attributes['password_plain'] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }
        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Drop the stored copy (e.g. right after a password reset link forces a new unknown password). */
    public function clearPlainPassword(): void
    {
        $this->attributes['password_plain'] = null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isBusinessAdmin(): bool
    {
        return $this->role === self::ROLE_BUSINESS_ADMIN;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isDemo(): bool
    {
        return (bool) $this->is_demo || ($this->business && $this->business->is_demo);
    }

    public function accountStatusLabel(): string
    {
        return ucfirst($this->status ?: 'active');
    }

    /** Human message shown at sign-in when the account is not active. */
    public function blockedMessage(): ?string
    {
        if ($this->status === 'blocked') {
            return 'Your account has been blocked. Contact the platform administrator.' . ($this->block_reason ? ' Reason: ' . $this->block_reason : '');
        }
        if ($this->status === 'suspended') {
            return 'Your account has been suspended. Contact the platform administrator.' . ($this->suspend_reason ? ' Reason: ' . $this->suspend_reason : '');
        }
        if ($this->status === 'disabled') {
            return 'This account has been deactivated. Contact the platform administrator to restore access.';
        }

        return null;
    }

    public function managementHistory()
    {
        return $this->hasMany(AccountManagementLog::class, 'user_id')->latest('id');
    }

    /** Invalidate other web sessions (and API tokens when $revokeTokens) without logging out the current request. */
    public function revokeSessions(bool $revokeTokens = true, bool $keepCurrentSession = false): void
    {
        $this->forceFill(['session_revoked_at' => now()])->save();
        if ($revokeTokens) {
            $this->tokens()->delete();
        }
        if ($keepCurrentSession && app()->bound('request') && request()->hasSession()) {
            request()->session()->put('session_issued_at', now()->timestamp);
        }
    }

    /** @return array<int, string> */
    public function permissionSlugs(): array
    {
        if ($this->isBusinessAdmin() || $this->isSuperAdmin()) {
            return Permission::pluck('slug')->all();
        }

        return $this->roles()
            ->with('permissions:id,slug')
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values()
            ->all();
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->isSuperAdmin() || $this->isBusinessAdmin()) {
            return true;
        }

        return in_array($slug, $this->permissionSlugs(), true);
    }
}
