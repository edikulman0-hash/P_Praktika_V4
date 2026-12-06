<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\SystemEventMail;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createDirection(): ActivityDirection
    {
        return ActivityDirection::create([
            'slug' => 'parks',
            'title' => 'Уборка парков и скверов',
            'description' => 'Уборка зелёных зон',
            'icon' => 'tree',
            'sort_order' => 1,
        ]);
    }

    private function createEvent(User $admin, ActivityDirection $direction, array $overrides = []): Event
    {
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $startsAt = now($tz)->addDays(5)->setTime(10, 0)->utc();
        $endsAt = now($tz)->addDays(5)->setTime(13, 0)->utc();
        $regStartsAt = now($tz)->subDays(2)->setTime(9, 0)->utc();
        $regEndsAt = now($tz)->addDays(3)->setTime(18, 0)->utc();

        return Event::create(array_merge([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Субботник в городском парке',
            'description' => str_repeat('Описание экологического субботника с участием волонтёрских команд. ', 3),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'location' => 'Городской парк',
            'max_participants' => 20,
            'registration_starts_at' => $regStartsAt,
            'registration_ends_at' => $regEndsAt,
            'status' => EventStatus::Draft,
            'version' => 1,
        ], $overrides));
    }

    public function test_admin_can_create_update_and_change_event_status(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $direction = $this->createDirection();
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');

        $payload = [
            'title' => 'Весенняя посадка деревьев',
            'direction_id' => $direction->id,
            'description' => str_repeat('Высадка саженцев деревьев и благоустройство городской территории. ', 3),
            'starts_at' => now($tz)->addDays(7)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'ends_at' => now($tz)->addDays(7)->setTime(14, 0)->format('Y-m-d\TH:i'),
            'location' => 'Центральный сквер',
            'max_participants' => 30,
            'registration_starts_at' => now($tz)->subDay()->setTime(9, 0)->format('Y-m-d\TH:i'),
            'registration_ends_at' => now($tz)->addDays(5)->setTime(18, 0)->format('Y-m-d\TH:i'),
        ];

        $this->actingAs($admin)
            ->post(route('events.store'), $payload)
            ->assertRedirect()
            ->assertSessionHas('success');

        $event = Event::where('title', 'Весенняя посадка деревьев')->firstOrFail();
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertSame(1, (int) $event->version);

        $this->actingAs($admin)
            ->post(route('events.status', $event), [
                'status' => EventStatus::RegistrationOpen->value,
            ])
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertSame(EventStatus::RegistrationOpen, $event->status);
        $this->assertSame(2, (int) $event->version);

        $this->actingAs($admin)
            ->put(route('events.update', $event), array_merge($payload, [
                'version' => $event->version,
                'location' => 'Обновлённый сквер',
            ]))
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertSame('Обновлённый сквер', $event->location);
        $this->assertSame(3, (int) $event->version);

        $this->actingAs($admin)
            ->put(route('events.update', $event), array_merge($payload, [
                'version' => 1,
                'location' => 'Конфликтная локация',
            ]))
            ->assertSessionHasErrors('version');
    }

    public function test_cancelling_event_cancels_active_registrations_and_notifies_members(): void
    {
        Notification::fake();
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $captain = User::factory()->create();
        $member = User::factory()->create();
        $direction = $this->createDirection();

        $team = Team::create([
            'name' => 'Зелёная волна',
            'normalized_name' => 'зелёная волна',
            'description' => 'Команда волонтёров',
            'captain_id' => $captain->id,
        ]);

        TeamMember::create(['team_id' => $team->id, 'user_id' => $captain->id, 'is_captain' => true, 'joined_at' => now()->subDays(3)]);
        TeamMember::create(['team_id' => $team->id, 'user_id' => $member->id, 'is_captain' => false, 'joined_at' => now()->subDays(3)]);

        $event = $this->createEvent($admin, $direction, [
            'status' => EventStatus::RegistrationOpen,
        ]);

        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $captain->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)
            ->post(route('events.status', $event), [
                'status' => EventStatus::Cancelled->value,
                'reason' => 'Сильный дождь и ухудшение погодных условий',
            ])
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('success');

        $event->refresh();
        $registration->refresh();

        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertSame(RegistrationStatus::CancelledByEvent, $registration->status);

        Notification::assertSentTo($captain, SystemEventNotification::class);
        Notification::assertSentTo($member, SystemEventNotification::class);
        Mail::assertQueued(SystemEventMail::class, fn (SystemEventMail $mail): bool => $mail->hasTo($captain->email));
        Mail::assertQueued(SystemEventMail::class, fn (SystemEventMail $mail): bool => $mail->hasTo($member->email));
    }

    public function test_non_admin_cannot_create_or_change_status_of_event(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $direction = $this->createDirection();
        $event = $this->createEvent($admin, $direction);

        $this->actingAs($user)
            ->get(route('events.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('events.status', $event), [
                'status' => EventStatus::RegistrationOpen->value,
            ])
            ->assertForbidden();
    }

    public function test_close_registrations_command_is_idempotent_on_second_run(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = $this->createDirection();

        $event = $this->createEvent($admin, $direction, [
            'status' => EventStatus::RegistrationOpen,
            'registration_starts_at' => now()->subDays(3),
            'registration_ends_at' => now()->subHour(),
            'version' => 1,
        ]);

        $this->artisan('events:close-registrations')
            ->assertExitCode(0);

        $event->refresh();
        $this->assertSame(EventStatus::RegistrationClosed, $event->status);
        $versionAfterFirstRun = (int) $event->version;
        $this->assertSame(2, $versionAfterFirstRun);

        $this->artisan('events:close-registrations')
            ->assertExitCode(0);

        $event->refresh();
        $this->assertSame(EventStatus::RegistrationClosed, $event->status);
        $this->assertSame($versionAfterFirstRun, (int) $event->version);
    }
}
