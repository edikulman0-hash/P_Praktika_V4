<?php

namespace App\Services\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\User;
use App\Services\EventImageService;
use App\Services\NotificationService;
use App\Services\SiteStatsService;
use App\Services\TeamEventSyncService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventMutationService
{
    public function __construct(
        private readonly EventImageService $imageService,
        private readonly TeamEventSyncService $eventSyncService,
        private readonly NotificationService $notificationService,
        private readonly SiteStatsService $statsService,
        private readonly EventAuditLogger $auditLogger,
    ) {}

    public function create(User $admin, array $data, ?UploadedFile $image, Request $request): Event
    {
        $imagePath = $image ? $this->imageService->storeUploadedImage($image) : null;

        try {
            $event = DB::transaction(function () use ($admin, $data, $imagePath, $request): Event {
                $event = Event::create([
                    'direction_id' => (int) $data['direction_id'],
                    'created_by' => $admin->id,
                    'title' => trim((string) $data['title']),
                    'description' => trim((string) $data['description']),
                    'starts_at' => $data['starts_at'],
                    'ends_at' => $data['ends_at'],
                    'location' => trim((string) $data['location']),
                    'max_participants' => (int) $data['max_participants'],
                    'registration_starts_at' => $data['registration_starts_at'],
                    'registration_ends_at' => $data['registration_ends_at'],
                    'status' => EventStatus::Draft,
                    'image_path' => $imagePath,
                    'version' => 1,
                ]);

                EventStatusHistory::create([
                    'event_id' => $event->id,
                    'changed_by' => $admin->id,
                    'from_status' => null,
                    'to_status' => EventStatus::Draft->value,
                    'reason' => 'Создание мероприятия',
                    'created_at' => now(),
                ]);

                $this->auditLogger->log($admin->id, 'event.created', $event->id, null, [
                    'title' => $event->title,
                    'status' => EventStatus::Draft->value,
                ], $request);

                return $event;
            });
        } catch (\Throwable $e) {
            if ($imagePath) {
                $this->imageService->deleteEventImages($imagePath);
            }
            throw $e;
        }

        $this->statsService->flush();

        return $event;
    }

    /**
     * @throws ValidationException
     */
    public function update(
        User $admin,
        Event $event,
        array $data,
        int $expectedVersion,
        ?UploadedFile $newImage,
        bool $removeImage,
        Request $request
    ): Event {
        if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
            abort(403);
        }

        $newUploadedPath = $newImage ? $this->imageService->storeUploadedImage($newImage) : null;
        $oldImageToDelete = null;
        $notifications = [];

        try {
            $updatedEvent = DB::transaction(function () use (
                $admin,
                $event,
                $data,
                $expectedVersion,
                $newUploadedPath,
                $removeImage,
                $request,
                &$oldImageToDelete,
                &$notifications
            ): Event {
                /** @var Event $locked */
                $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                if ((int) $locked->version !== $expectedVersion) {
                    throw ValidationException::withMessages([
                        'version' => __('ecocity.messages.event_optimistic_lock'),
                    ]);
                }

                if (in_array($locked->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                    abort(403);
                }

                $isClosed = $locked->status === EventStatus::RegistrationClosed;
                $startsAt = $isClosed ? $locked->starts_at : Carbon::parse($data['starts_at']);
                $endsAt = $isClosed ? $locked->ends_at : Carbon::parse($data['ends_at']);
                $maxParticipants = $isClosed ? $locked->max_participants : (int) $data['max_participants'];
                $newLocation = trim((string) $data['location']);

                if (! $isClosed && $locked->status === EventStatus::RegistrationOpen) {
                    $occupied = (int) EventRegistration::where('event_id', $locked->id)
                        ->where('status', RegistrationStatus::Confirmed->value)
                        ->sum('participants_count');

                    if ($maxParticipants < $occupied) {
                        throw ValidationException::withMessages([
                            'max_participants' => "Максимальное количество участников не может быть меньше уже занятых мест ({$occupied}).",
                        ]);
                    }
                }

                $oldValues = [
                    'title' => $locked->title,
                    'location' => $locked->location,
                    'starts_at' => $locked->starts_at->toIso8601String(),
                    'ends_at' => $locked->ends_at->toIso8601String(),
                    'max_participants' => $locked->max_participants,
                ];

                $oldLimit = $locked->max_participants;
                $scheduleOrLocationChanged = ! $locked->starts_at->equalTo($startsAt)
                    || ! $locked->ends_at->equalTo($endsAt)
                    || $locked->location !== $newLocation;

                $finalImagePath = $locked->image_path;
                if ($newUploadedPath !== null) {
                    $oldImageToDelete = $locked->image_path;
                    $finalImagePath = $newUploadedPath;
                } elseif ($removeImage) {
                    $oldImageToDelete = $locked->image_path;
                    $finalImagePath = null;
                }

                $locked->update([
                    'direction_id' => (int) $data['direction_id'],
                    'title' => trim((string) $data['title']),
                    'description' => trim((string) $data['description']),
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'location' => $newLocation,
                    'max_participants' => $maxParticipants,
                    'registration_starts_at' => $data['registration_starts_at'],
                    'registration_ends_at' => $data['registration_ends_at'],
                    'image_path' => $finalImagePath,
                    'version' => $locked->version + 1,
                ]);

                if ($locked->status === EventStatus::RegistrationOpen && $maxParticipants > $oldLimit) {
                    $this->eventSyncService->promoteWaitlistIfPossible($locked->id, $notifications);
                }

                if ($scheduleOrLocationChanged) {
                    $this->collectScheduleChangeNotifications($locked, $notifications);
                }

                $this->auditLogger->log($admin->id, 'event.updated', $locked->id, $oldValues, [
                    'title' => $locked->title,
                    'location' => $locked->location,
                    'starts_at' => $locked->starts_at->toIso8601String(),
                    'ends_at' => $locked->ends_at->toIso8601String(),
                    'max_participants' => $locked->max_participants,
                ], $request);

                return $locked;
            });
        } catch (\Throwable $e) {
            if ($newUploadedPath !== null) {
                $this->imageService->deleteEventImages($newUploadedPath);
            }
            throw $e;
        }

        if ($oldImageToDelete !== null) {
            $this->imageService->deleteEventImages($oldImageToDelete);
        }

        $this->statsService->flush();

        foreach ($notifications as [$recipient, $title, $message, $url]) {
            $this->notificationService->notify($recipient, $title, $message, $url);
        }

        return $updatedEvent;
    }

    public function deleteDraft(User $admin, Event $event, Request $request): void
    {
        if ($event->status !== EventStatus::Draft) {
            abort(403);
        }

        $imagePath = $event->image_path;

        DB::transaction(function () use ($admin, $event, $request): void {
            /** @var Event $locked */
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== EventStatus::Draft) {
                abort(403);
            }

            $this->auditLogger->log($admin->id, 'event.deleted', $locked->id, [
                'title' => $locked->title,
            ], null, $request);

            $locked->delete();
        });

        if ($imagePath) {
            $this->imageService->deleteEventImages($imagePath);
        }

        $this->statsService->flush();
    }

    private function collectScheduleChangeNotifications(Event $event, array &$notifications): void
    {
        $confirmedRegs = EventRegistration::with('team.activeMembers.user')
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->get();

        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $formattedStart = $event->starts_at->timezone($tz)->format('d.m.Y H:i');

        foreach ($confirmedRegs as $reg) {
            foreach ($reg->team?->activeMembers ?? [] as $member) {
                if ($member->user) {
                    $notifications[] = [
                        $member->user,
                        'Изменены условия мероприятия',
                        "Обновлены дата, время или место проведения мероприятия «{$event->title}»: {$formattedStart}, {$event->location}.",
                        '/events/'.$event->id,
                    ];
                }
            }
        }
    }
}
