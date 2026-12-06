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
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactInputs();

        $merge = [];

        if ($this->has('full_name') && is_string($this->input('full_name'))) {
            $merge['full_name'] = trim(preg_replace('/\s+/u', ' ', $this->input('full_name')) ?? '');
        }

        if ($this->has('team_name')) {
            if (is_string($this->input('team_name'))) {
                $cleanedTeamName = trim(preg_replace('/\s+/u', ' ', $this->input('team_name')) ?? '');
                $merge['team_name'] = $cleanedTeamName !== '' ? $cleanedTeamName : null;
            } elseif ($this->input('team_name') === null) {
                $merge['team_name'] = null;
            }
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

        return [
            'website' => ['nullable', 'string', 'max:255'],
            'full_name' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[\p{L}-]+(?:\s+[\p{L}-]+)+$/u',
            ],
            'email' => $contactRules['email'],
            'phone' => $contactRules['phone'],
            'participation_format' => ['required', 'string', Rule::enum(ParticipationFormat::class)],
            'team_name' => [
                'nullable',
                'string',
                'min:2',
                'max:50',
                Rule::requiredIf(fn (): bool => $this->input('participation_format') === ParticipationFormat::Team->value),
            ],
            'direction_id' => ['required', 'integer', 'exists:activity_directions,id'],
            'preferred_time' => ['nullable', 'string', Rule::enum(PreferredTime::class)],
            'personal_data_agreed' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.regex' => 'Укажите имя и фамилию (минимум два слова из букв или дефиса).',
            'team_name.required' => 'Укажите название команды для командного формата участия.',
            'personal_data_agreed.accepted' => 'Необходимо согласие на обработку персональных данных.',
        ];
    }
}
