<?php

namespace App\Http\Requests\Volunteer;

use App\Enums\ParticipationFormat;
use App\Enums\PreferredTime;
use App\Http\Requests\Concerns\UserRegistrationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVolunteerApplicationRequest extends FormRequest
{
    use UserRegistrationRules;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactInputs();

        $merge = [];
        if ($this->has('full_name') && is_string($this->input('full_name'))) {
            $merge['full_name'] = trim(preg_replace('/\s+/u', ' ', $this->input('full_name')) ?? '');
        }
        if ($this->has('team_name') && is_string($this->input('team_name'))) {
            $trimmedTeam = trim(preg_replace('/\s+/u', ' ', $this->input('team_name')) ?? '');
            $merge['team_name'] = $trimmedTeam === '' ? null : $trimmedTeam;
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $contactRules = $this->commonUserContactRules(null, false);

        return array_merge(
            [
                'full_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}-]+(?:\s+[\p{L}-]+)+$/u'],
            ],
            $contactRules,
            [
                'participation_format' => ['required', Rule::enum(ParticipationFormat::class)],
                'team_name' => [
                    'nullable',
                    'required_if:participation_format,team',
                    'string',
                    'min:2',
                    'max:50',
                ],
                'direction_id' => ['required', 'integer', 'exists:activity_directions,id'],
                'preferred_time' => ['nullable', Rule::enum(PreferredTime::class)],
                'personal_data_agreed' => ['accepted'],
            ]
        );
    }
}
