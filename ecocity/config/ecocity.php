<?php

return [
    'min_team_size' => (int) env('ECOCITY_MIN_TEAM_SIZE', 2),
    'max_team_size' => (int) env('ECOCITY_MAX_TEAM_SIZE', 10),
    'invite_ttl_hours' => (int) env('ECOCITY_INVITE_TTL_HOURS', 72),
    'invite_max_uses' => (int) env('ECOCITY_INVITE_MAX_USES', 5),
    'reapply_cooldown_hours' => (int) env('ECOCITY_REAPPLY_COOLDOWN_HOURS', 24),
    'volunteer_form_rate_limit' => (int) env('ECOCITY_VOLUNTEER_FORM_RATE_LIMIT', 3),
    'login_max_attempts' => (int) env('ECOCITY_LOGIN_MAX_ATTEMPTS', 5),
    'stats_cache_minutes' => (int) env('ECOCITY_STATS_CACHE_MINUTES', 10),
    'display_timezone' => 'Asia/Almaty',
];
