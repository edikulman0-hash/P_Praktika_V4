<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'direction_id',
        'created_by',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'location',
        'max_participants',
        'registration_starts_at',
        'registration_ends_at',
        'status',
        'image_path',
        'cancel_reason',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'max_participants' => 'integer',
            'version' => 'integer',
            'status' => EventStatus::class,
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(ActivityDirection::class, 'direction_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->where('status', RegistrationStatus::Confirmed);
    }

    public function waitlistedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->where('status', RegistrationStatus::Waitlisted)
            ->orderBy('waitlist_position');
    }

    public function occupiedSeatsCount(): int
    {
        if (array_key_exists('confirmed_participants_sum', $this->attributes)) {
            return (int) ($this->attributes['confirmed_participants_sum'] ?? 0);
        }

        if ($this->relationLoaded('confirmedRegistrations')) {
            return (int) $this->confirmedRegistrations->sum('participants_count');
        }

        return (int) $this->confirmedRegistrations()->sum('participants_count');
    }

    public function freeSeatsCount(): int
    {
        return max(0, $this->max_participants - $this->occupiedSeatsCount());
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            EventStatus::RegistrationOpen => 'badge-open',
            EventStatus::RegistrationClosed => 'badge-closed',
            EventStatus::Completed => 'badge-completed',
            EventStatus::Cancelled => 'badge-cancelled',
            default => '',
        };
    }

    public function formattedDuration(): string
    {
        $minutes = (int) $this->starts_at->diffInMinutes($this->ends_at);
        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        return $rem > 0 ? "{$hours} ч {$rem} мин" : "{$hours} ч";
    }
}
