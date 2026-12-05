<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneNormalizer;
use Illuminate\Validation\Rule;

trait UserRegistrationRules
{
    protected function normalizeContactInputs(): void
    {
        $merge = [];

        if ($this->has('email') && is_string($this->input('email'))) {
            $merge['email'] = mb_strtolower(trim($this->input('email')));
        }

        if ($this->has('phone') && is_string($this->input('phone'))) {
            $merge['phone'] = PhoneNormalizer::normalize($this->input('phone'));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function commonUserContactRules(?int $ignoreUserId = null, bool $uniqueUser = true): array
    {
        $emailRules = ['required', 'string', 'email', 'max:255'];
        $phoneRules = ['required', 'string', 'regex:/^\+7\d{10}$/'];

        if ($uniqueUser) {
            $emailUnique = Rule::unique('users', 'email');
            $phoneUnique = Rule::unique('users', 'phone');

            if ($ignoreUserId !== null) {
                $emailUnique->ignore($ignoreUserId);
                $phoneUnique->ignore($ignoreUserId);
            }

            $emailRules[] = $emailUnique;
            $phoneRules[] = $phoneUnique;
        }

        return [
            'email' => $emailRules,
            'phone' => $phoneRules,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected function passwordStrengthRules(): array
    {
        return [
            'required',
            'string',
            'min:8',
            'max:128',
            'regex:/^(?=.*[A-Za-zА-Яа-яЁё])(?=.*\d).+$/u',
            'confirmed',
        ];
    }
}
