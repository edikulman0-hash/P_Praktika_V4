<?php

namespace App\Http\Requests;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Event::class) ?? false;
    }

    public function rules(): array
    {
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:activity_directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', "min:{$minTeamSize}", 'max:1000'],
            'registration_starts_at' => ['required', 'date'],
            'registration_ends_at' => ['required', 'date'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $tz = config('ecocity.display_timezone', 'Asia/Almaty');

                $startsAt = Carbon::parse((string) $this->input('starts_at'), $tz)->utc();
                $endsAt = Carbon::parse((string) $this->input('ends_at'), $tz)->utc();
                $regStartsAt = Carbon::parse((string) $this->input('registration_starts_at'), $tz)->utc();
                $regEndsAt = Carbon::parse((string) $this->input('registration_ends_at'), $tz)->utc();

                if ($endsAt->lte($startsAt)) {
                    $validator->errors()->add('ends_at', 'Дата и время окончания мероприятия должны быть позже начала.');
                } elseif ($startsAt->diffInMinutes($endsAt) > 12 * 60) {
                    $validator->errors()->add('ends_at', 'Продолжительность мероприятия не может превышать 12 часов.');
                }

                if ($regEndsAt->lt($regStartsAt)) {
                    $validator->errors()->add('registration_ends_at', 'Окончание регистрации не может быть раньше её начала.');
                }

                if ($regEndsAt->gt($startsAt)) {
                    $validator->errors()->add('registration_ends_at', 'Окончание регистрации не может быть позже начала мероприятия.');
                }
            },
        ];
    }

    /**
     * Возвращает подготовленные данные с датами в UTC.
     */
    public function payload(): array
    {
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $validated = $this->validated();

        $validated['starts_at'] = Carbon::parse((string) $validated['starts_at'], $tz)->utc();
        $validated['ends_at'] = Carbon::parse((string) $validated['ends_at'], $tz)->utc();
        $validated['registration_starts_at'] = Carbon::parse((string) $validated['registration_starts_at'], $tz)->utc();
        $validated['registration_ends_at'] = Carbon::parse((string) $validated['registration_ends_at'], $tz)->utc();

        return $validated;
    }
}
