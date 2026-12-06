<?php

namespace App\Services;

use App\Enums\ParticipationFormat;
use App\Enums\PreferredTime;
use App\Enums\VolunteerApplicationStatus;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VolunteerApplicationService
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function submit(array $data): VolunteerApplication
    {
        $email = mb_strtolower(trim((string) $data['email']));

        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Пользователь с таким адресом электронной почты уже зарегистрирован. Пожалуйста, войдите в систему.',
            ]);
        }

        return DB::transaction(function () use ($data, $email): VolunteerApplication {
            $hasPending = VolunteerApplication::where('email', $email)
                ->where('status', VolunteerApplicationStatus::Pending->value)
                ->lockForUpdate()
                ->exists();

            if ($hasPending) {
                throw ValidationException::withMessages([
                    'email' => 'Заявка с этим адресом электронной почты уже находится на рассмотрении.',
                ]);
            }

            $format = $data['participation_format'] instanceof ParticipationFormat
                ? $data['participation_format']
                : ParticipationFormat::from((string) $data['participation_format']);

            $preferredTime = null;
            if (! empty($data['preferred_time'])) {
                $preferredTime = $data['preferred_time'] instanceof PreferredTime
                    ? $data['preferred_time']
                    : PreferredTime::from((string) $data['preferred_time']);
            }

            $teamName = null;
            if ($format === ParticipationFormat::Team && isset($data['team_name']) && trim((string) $data['team_name']) !== '') {
                $teamName = trim(preg_replace('/\s+/u', ' ', (string) $data['team_name']) ?? '');
            }

            return VolunteerApplication::create([
                'full_name' => trim(preg_replace('/\s+/u', ' ', (string) $data['full_name']) ?? ''),
                'email' => $email,
                'phone' => trim((string) $data['phone']),
                'participation_format' => $format,
                'team_name' => $teamName,
                'direction_id' => (int) $data['direction_id'],
                'preferred_time' => $preferredTime,
                'personal_data_agreed' => (bool) ($data['personal_data_agreed'] ?? false),
                'status' => VolunteerApplicationStatus::Pending,
            ]);
        });
    }
}
