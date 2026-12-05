<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\PreferredTime;
use App\Enums\VolunteerApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'participation_format',
        'team_name',
        'direction_id',
        'preferred_time',
        'personal_data_agreed',
        'status',
        'reviewed_by',
        'reviewed_at',
        'reject_reason',
        'created_user_id',
    ];

    protected function casts(): array
    {
        return [
            'participation_format' => ParticipationFormat::class,
            'preferred_time' => PreferredTime::class,
            'personal_data_agreed' => 'boolean',
            'status' => VolunteerApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(ActivityDirection::class, 'direction_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function createdUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_user_id');
    }
}
