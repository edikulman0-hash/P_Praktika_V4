<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\UserRegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use UserRegistrationRules;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactInputs();

        if ($this->has('name') && is_string($this->input('name'))) {
            $this->merge(['name' => trim(preg_replace('/\s+/u', ' ', $this->input('name')) ?? '')]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge(
            [
                'name' => ['required', 'string', 'min:2', 'max:100'],
            ],
            $this->commonUserContactRules(),
            [
                'password' => $this->passwordStrengthRules(),
            ]
        );
    }
}
