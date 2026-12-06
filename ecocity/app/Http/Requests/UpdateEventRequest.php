<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        return $event !== null && ($this->user()?->can('update', $event) ?? false);
    }

    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');
        $isClosed = $event->status === EventStatus::RegistrationClosed;
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        return [
            'version' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:activity_directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => $isClosed ? ['nullable', 'date'] : ['required', 'date'],
            'ends_at' => $isClosed ? ['nullable', 'date'] : ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'max_participants' => $isClosed ? ['nullable', 'integer'] : ['required', 'integer', "min:{$minTeamSize}", 'max:1000'],
            'registration_starts_at' => ['required', 'date'],
            'registration_ends_at' => ['required', 'date'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Event $event */
                $event = $this->route('event');
                $tz = config('ecocity.display_timezone', 'Asia/Almaty');
                $isClosed = $event->status === EventStatus::RegistrationClosed;

                $startsAt = $isClosed
                    ? $event->starts_at->copy()->utc()
                    : Carbon::parse((string) $this->input('starts_at'), $tz)->utc();

                $endsAt = $isClosed
                    ? $event->ends_at->copy()->utc()
                    : Carbon::parse((string) $this->input('ends_at'), $tz)->utc();

                $regStartsAt = Carbon::parse((string) $this->input('registration_starts_at'), $tz)->utc();
                $regEndsAt = Carbon::parse((string) $this->input('registration_ends_at'), $tz)->utc();

                if (! $isClosed) {
                    if ($endsAt->lte($startsAt)) {
                        $validator->errors()->add('ends_at', 'Дата и время окончания мероприятия должны быть позже начала.');
                    } elseif ($startsAt->diffInMinutes($endsAt) > 12 * 60) {
                        $validator->errors()->add('ends_at', 'Продолжительность мероприятия не может превышать 12 часов.');
                    }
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

    public function payload(): array
    {
        /** @var Event $event */
        $event = $this->route('event');
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $isClosed = $event->status === EventStatus::RegistrationClosed;
        $validated = $this->validated();

        $validated['starts_at'] = $isClosed
            ? $event->starts_at->copy()->utc()
            : Carbon::parse((string) $validated['starts_at'], $tz)->utc();

        $validated['ends_at'] = $isClosed
            ? $event->ends_at->copy()->utc()
            : Carbon::parse((string) $validated['ends_at'], $tz)->utc();

        $validated['max_participants'] = $isClosed
            ? $event->max_participants
            : (int) $validated['max_participants'];

        $validated['registration_starts_at'] = Carbon::parse((string) $validated['registration_starts_at'], $tz)->utc();
        $validated['registration_ends_at'] = Carbon::parse((string) $validated['registration_ends_at'], $tz)->utc();

        return $validated;
    }
}
