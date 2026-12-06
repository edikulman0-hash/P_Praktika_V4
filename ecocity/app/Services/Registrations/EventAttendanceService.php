<?php

namespace App\Services\Registrations;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\User;
use App\Services\SiteStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventAttendanceService
{
    public function __construct(
        private readonly SiteStatsService $statsService,
        private readonly RegistrationAuditLogger $auditLogger,
    ) {}

    /**
     * Сохранение отметок присутствия участников подтверждённой регистрации (раздел 8.6).
     *
     * @param  array<int, int|string>  $attendedMemberIds
     *
     * @throws ValidationException
     */
    public function saveAttendance(User $admin, Event $event, EventRegistration $registration, array $attendedMemberIds, Request $request): void
    {
        if (! $admin->isAdmin()) {
            abort(403);
        }

        if ($registration->event_id !== $event->id) {
            abort(404);
        }

        if ($event->status !== EventStatus::Completed || $registration->status !== RegistrationStatus::Confirmed) {
            abort(403);
        }

        if ($event->ends_at->addDays(7)->lt(now())) {
            throw ValidationException::withMessages([
                'attendance' => 'Редактирование отметок присутствия доступно только в течение 7 дней после окончания мероприятия.',
            ]);
        }

        $checkedSet = array_map('intval', $attendedMemberIds);

        DB::transaction(function () use ($admin, $event, $registration, $checkedSet, $request): void {
            /** @var EventRegistration $lockedReg */
            $lockedReg = EventRegistration::with('members')
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            $validIds = $lockedReg->members->pluck('id')->all();
            foreach ($checkedSet as $submittedId) {
                if (! in_array($submittedId, $validIds, true)) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Обнаружен некорректный идентификатор участника в форме отметки присутствия.',
                    ]);
                }
            }

            $now = now();
            $presentCount = 0;

            /** @var EventRegistrationMember $member */
            foreach ($lockedReg->members as $member) {
                $isPresent = in_array($member->id, $checkedSet, true);
                if ($isPresent) {
                    $presentCount++;
                }
                $member->update([
                    'attended' => $isPresent,
                    'marked_by' => $admin->id,
                    'marked_at' => $now,
                ]);
            }

            $this->auditLogger->log($admin->id, 'registration.attendance_marked', $lockedReg->id, null, [
                'event_id' => $event->id,
                'team_id' => $lockedReg->team_id,
                'present_count' => $presentCount,
                'total_count' => $lockedReg->members->count(),
            ], $request);
        });

        $this->statsService->flush();
    }
}
