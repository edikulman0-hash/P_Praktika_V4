<?php

namespace App\Services;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Models\VolunteerApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class VolunteerApplicationService
{
    /**
     * @throws ValidationException
     */
    public function submit(array $data, Request $request): VolunteerApplication
    {
        $limit = (int) config('ecocity.volunteer_form_rate_limit', 3);
        $key = 'volunteer-form:'.(string) $request->ip();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw ValidationException::withMessages([
                'email' => __('ecocity.messages.volunteer_rate_limited'),
            ]);
        }

        RateLimiter::hit($key, 3600);

        $format = $data['participation_format'] instanceof ParticipationFormat
            ? $data['participation_format']
            : ParticipationFormat::from((string) $data['participation_format']);

        return VolunteerApplication::create([
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'participation_format' => $format,
            'team_name' => $format === ParticipationFormat::Team ? ($data['team_name'] ?? null) : null,
            'direction_id' => (int) $data['direction_id'],
            'preferred_time' => $data['preferred_time'] ?? null,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);
    }
}
