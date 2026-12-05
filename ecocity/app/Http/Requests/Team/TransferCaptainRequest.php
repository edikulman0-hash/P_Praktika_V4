<?php

namespace App\Http\Requests\Team;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;

class TransferCaptainRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Team|null $team */
        $team = $this->route('team');

        return $this->user() !== null && $team !== null && $this->user()->can('manageMembers', $team);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'new_captain_id' => ['required', 'integer', 'exists:users,id'],
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }
}
