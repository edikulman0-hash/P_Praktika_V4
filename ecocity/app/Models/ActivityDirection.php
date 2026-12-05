<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityDirection extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'description',
        'icon',
        'sort_order',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'direction_id');
    }

    public function volunteerApplications(): HasMany
    {
        return $this->hasMany(VolunteerApplication::class, 'direction_id');
    }
}
