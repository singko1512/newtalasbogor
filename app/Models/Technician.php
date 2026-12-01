<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Technician extends Model
{
    use HasFactory;

    public const SPECIALTIES = [
        'Teknisi Jaringan' => 'Teknisi Jaringan',
        'Teknisi Hardware' => 'Teknisi Hardware',
        'Teknisi Software' => 'Teknisi Software',
        'Administrator Server' => 'Administrator Server',
        'Pengelola Aplikasi & Website' => 'Pengelola Aplikasi & Website',
        'Lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'user_id',
        'specialty',
        'skill_notes',
        'max_concurrent_tickets',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'max_concurrent_tickets' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_technician_id');
    }

    public function activeTickets(): HasMany
    {
        return $this->assignedTickets()->whereNotIn('status', [Ticket::STATUS_RESOLVED, Ticket::STATUS_CLOSED]);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true)->whereHas('user', fn (Builder $q) => $q->active());
    }
}
