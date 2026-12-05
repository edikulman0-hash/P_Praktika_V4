<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class SiteStatsService
{
    public const CACHE_KEY = 'ecocity.site_stats';

    /**
     * @return array{volunteers: int, teams: int, completed_events: int, attended_volunteers: int}
     */
    public function getStats(): array
    {
        $minutes = (int) config('ecocity.stats_cache_minutes', 10);

        return Cache::remember(self::CACHE_KEY, now()->addMinutes($minutes), function (): array {
            $volunteers = User::where('role', UserRole::User)
                ->where('is_blocked', false)
                ->count();

            $teams = Team::whereNull('disbanded_at')->count();

            $completedEvents = Event::where('status', EventStatus::Completed)->count();

            $attendedVolunteers = EventRegistrationMember::where('attended', true)
                ->whereHas('registration.event', fn ($q) => $q->where('status', EventStatus::Completed))
                ->count();

            return [
                'volunteers' => $volunteers,
                'teams' => $teams,
                'completed_events' => $completedEvents,
                'attended_volunteers' => $attendedVolunteers,
            ];
        });
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
