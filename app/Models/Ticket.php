<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    use HasFactory;

    public const TYPE_INCIDENT = 'incident';

    public const TYPE_SERVICE_REQUEST = 'service_request';

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_CRITICAL = 'critical';

    public const STATUS_OPEN = 'open';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN => 'Menunggu Respon',
        self::STATUS_ASSIGNED => 'Diterima Pegawai',
        self::STATUS_IN_PROGRESS => 'Sedang Diproses',
        self::STATUS_PENDING => 'Menunggu Berkas',
        self::STATUS_RESOLVED => 'Layanan Selesai',
        self::STATUS_CLOSED => 'Ditutup',
    ];

    public const PRIORITIES = [
        self::PRIORITY_LOW => 'Normal',
        self::PRIORITY_MEDIUM => 'Sedang',
        self::PRIORITY_HIGH => 'Prioritas',
        self::PRIORITY_CRITICAL => 'Mendesak',
    ];

    public const TYPES = [
        self::TYPE_SERVICE_REQUEST => 'Pengajuan Layanan Baru (Domain, Hosting, Email, SSL, API)',
        self::TYPE_INCIDENT => 'Pertanyaan / Kendala Layanan',
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_ASSIGNED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_PENDING,
    ];

    public const COMPLETED_STATUSES = [
        self::STATUS_RESOLVED,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'ticket_number',
        'user_id',
        'department_id',
        'category_id',
        'subcategory_id',
        'assigned_technician_id',
        'verified_by',
        'closed_by',
        'title',
        'ticket_type',
        'location_detail',
        'urgency',
        'priority',
        'status',
        'description',
        'resolution_summary',
        'is_verified',
        'verified_at',
        'first_response_at',
        'response_due_at',
        'resolution_due_at',
        'pending_started_at',
        'sla_paused_minutes',
        'sla_warning_notified_at',
        'sla_breach_notified_at',
        'resolved_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'first_response_at' => 'datetime',
            'response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'pending_started_at' => 'datetime',
            'sla_paused_minutes' => 'integer',
            'sla_warning_notified_at' => 'datetime',
            'sla_breach_notified_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function assignedTechnician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'assigned_technician_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class)->orderByDesc('assigned_at');
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class)->where('is_current', true);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class)->orderBy('created_at');
    }

    public function publicReplies(): HasMany
    {
        return $this->replies()->where('is_internal_note', false);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class)->orderBy('created_at');
    }

    public function initialAttachments(): HasMany
    {
        return $this->attachments()->whereNull('ticket_reply_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(Rating::class);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, self::COMPLETED_STATUSES, true);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function typeLabel(): string
    {
        return $this->ticket_type === self::TYPE_SERVICE_REQUEST ? 'Pengajuan Layanan' : 'Pertanyaan / Kendala';
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            self::STATUS_OPEN => ['label' => 'Menunggu Respon', 'class' => 'bg-blue-50 text-blue-700 ring-blue-600/20', 'dot' => 'bg-blue-500'],
            self::STATUS_ASSIGNED => ['label' => 'Diterima Pegawai', 'class' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20', 'dot' => 'bg-indigo-500'],
            self::STATUS_IN_PROGRESS => ['label' => 'Sedang Diproses', 'class' => 'bg-sky-50 text-sky-700 ring-sky-600/20', 'dot' => 'bg-sky-500'],
            self::STATUS_PENDING => ['label' => 'Menunggu Berkas', 'class' => 'bg-amber-50 text-amber-800 ring-amber-600/20', 'dot' => 'bg-amber-500'],
            self::STATUS_RESOLVED => ['label' => 'Layanan Selesai', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500'],
            self::STATUS_CLOSED => ['label' => 'Ditutup', 'class' => 'bg-slate-100 text-slate-700 ring-slate-500/20', 'dot' => 'bg-slate-500'],
            default => ['label' => ucfirst($this->status), 'class' => 'bg-slate-100 text-slate-700 ring-slate-500/20', 'dot' => 'bg-slate-400'],
        };
    }

    public function priorityBadge(): array
    {
        return match ($this->priority) {
            self::PRIORITY_CRITICAL => ['label' => 'Mendesak', 'class' => 'bg-red-50 text-red-700 ring-red-600/20'],
            self::PRIORITY_HIGH => ['label' => 'Prioritas', 'class' => 'bg-orange-50 text-orange-700 ring-orange-600/20'],
            self::PRIORITY_MEDIUM => ['label' => 'Sedang', 'class' => 'bg-amber-50 text-amber-700 ring-amber-600/20'],
            default => ['label' => 'Normal', 'class' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        };
    }

    public function progressStepNumber(): int
    {
        return match ($this->status) {
            self::STATUS_OPEN => 1,
            self::STATUS_ASSIGNED => 2,
            self::STATUS_IN_PROGRESS => 3,
            self::STATUS_PENDING => 4,
            self::STATUS_RESOLVED => 5,
            self::STATUS_CLOSED => 6,
            default => 1,
        };
    }

    public function urgencyLabel(): string
    {
        return match ($this->urgency) {
            self::PRIORITY_CRITICAL => 'Kritis',
            self::PRIORITY_HIGH => 'Tinggi',
            self::PRIORITY_MEDIUM => 'Sedang',
            default => 'Rendah',
        };
    }

    public function slaProgressPercent(): int
    {
        if (! $this->resolution_due_at || ! $this->created_at) {
            return 0;
        }

        $totalSeconds = max(1, $this->created_at->diffInSeconds($this->resolution_due_at, false));
        $referenceTime = $this->resolved_at ?? $this->closed_at ?? ($this->status === self::STATUS_PENDING && $this->pending_started_at ? $this->pending_started_at : now());
        $elapsedSeconds = max(0, $this->created_at->diffInSeconds($referenceTime, false));

        return (int) min(100, round(($elapsedSeconds / $totalSeconds) * 100));
    }

    public function slaState(int $warningThreshold = 80): string
    {
        if (! $this->resolution_due_at) {
            return 'on_track';
        }

        $completedAt = $this->resolved_at ?? $this->closed_at;
        if ($completedAt) {
            return $completedAt->lte($this->resolution_due_at) ? 'met' : 'breached';
        }

        if ($this->status === self::STATUS_PENDING) {
            return 'paused';
        }

        if (now()->gt($this->resolution_due_at)) {
            return 'breached';
        }

        return $this->slaProgressPercent() >= $warningThreshold ? 'warning' : 'on_track';
    }

    public function slaBadge(int $warningThreshold = 80): array
    {
        return match ($this->slaState($warningThreshold)) {
            'met' => ['label' => 'Memenuhi SLA', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
            'breached' => ['label' => 'Melewati SLA', 'class' => 'bg-red-50 text-red-700 ring-red-600/20'],
            'warning' => ['label' => 'Mendekati SLA', 'class' => 'bg-amber-50 text-amber-800 ring-amber-600/20'],
            'paused' => ['label' => 'SLA Dijeda (Pending)', 'class' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
            default => ['label' => 'Sesuai SLA', 'class' => 'bg-blue-50 text-blue-700 ring-blue-600/20'],
        };
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereIn('status', self::COMPLETED_STATUSES);
    }
}
