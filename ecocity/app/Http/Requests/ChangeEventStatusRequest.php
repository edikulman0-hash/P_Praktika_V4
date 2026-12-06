<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeEventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        return $event !== null && ($this->user()?->can('changeStatus', $event) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(EventStatus::class)],
            'reason' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => $this->input('status') === EventStatus::Cancelled->value),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->input('status') === EventStatus::Cancelled->value && mb_strlen(trim((string) $value)) < 10) {
                        $fail('Для отмены мероприятия необходимо указать причину (не менее 10 символов).');
                    }
                },
            ],
        ];
    }
}
