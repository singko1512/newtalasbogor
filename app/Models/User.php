<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_INACTIVE = 'inactive';

    /** @var list<string> */
    protected $fillable = [
        'role_id',
        'department_id',
        'nip',
        'name',
        'email',
        'phone',
        'position',
        'avatar_path',
        'account_status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'email_verified_at',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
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
            'verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function technician(): HasOne
    {
        return $this->hasOne(Technician::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function unreadAppNotifications(): HasMany
    {
        return $this->appNotifications()->where('is_read', false);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function roleSlug(): string
    {
        return $this->role?->slug ?? Role::PEGAWAI;
    }

    public function isPegawai(): bool
    {
        return $this->roleSlug() === Role::PEGAWAI;
    }

    public function isPetugas(): bool
    {
        return $this->roleSlug() === Role::PETUGAS;
    }

    public function isSupervisor(): bool
    {
        return $this->roleSlug() === Role::SUPERVISOR;
    }

    public function isStaff(): bool
    {
        return in_array($this->roleSlug(), [Role::PETUGAS, Role::SUPERVISOR], true);
    }

    public function isActive(): bool
    {
        return ($this->account_status ?? self::STATUS_ACTIVE) === self::STATUS_ACTIVE;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->roleSlug(), $roles, true);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = collect($parts)->take(2)->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');

        return $initials !== '' ? $initials : 'U';
    }

    /**
     * @return array{label: string, class: string}
     */
    public function statusBadge(): array
    {
        return match ($this->account_status ?? self::STATUS_ACTIVE) {
            self::STATUS_ACTIVE => ['label' => 'Aktif', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
            self::STATUS_PENDING => ['label' => 'Menunggu Aktivasi', 'class' => 'bg-amber-50 text-amber-700 ring-amber-600/20'],
            self::STATUS_REJECTED => ['label' => 'Ditolak', 'class' => 'bg-red-50 text-red-700 ring-red-600/20'],
            default => ['label' => 'Nonaktif', 'class' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        };
    }

    public function dashboardRoute(): string
    {
        return $this->isStaff() ? route('staff.dashboard') : route('pegawai.dashboard');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('account_status', self::STATUS_ACTIVE);
    }

    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereHas('role', fn (Builder $q): Builder => $q->whereIn('slug', [Role::PETUGAS, Role::SUPERVISOR]));
    }
}
