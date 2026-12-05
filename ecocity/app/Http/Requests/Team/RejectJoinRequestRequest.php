<?php

namespace App\Http\Requests\Team;

use App\Models\TeamJoinRequest;
use Illuminate\Foundation\Http\FormRequest;

class RejectJoinRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var TeamJoinRequest|null $joinRequest */
        $joinRequest = $this->route('joinRequest');

        return $this->user() !== null
            && $joinRequest !== null
            && $joinRequest->team !== null
            && $this->user()->can('manageMembers', $joinRequest->team);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
