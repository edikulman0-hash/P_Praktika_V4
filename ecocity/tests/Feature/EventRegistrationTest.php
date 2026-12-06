<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function createDirection(): ActivityDirection
    {
        return ActivityDirection::create([
            'slug' => 'parks',
            'title' => 'Уборка парков',
            'description' => 'Экологическая уборка',
            'icon' => 'tree',
            'sort_order' => 1,
        ]);
    }

    private function createOpenEvent(User $admin, ActivityDirection $direction, int $maxParticipants = 10, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Эко-субботник в парке',
            'description' => str_repeat('Описание массового волонтёрского мероприятия по уборке территории. ', 3),
            'starts_at' => now()->addDays(5)->setTime(10, 0),
            'ends_at' => now()->addDays(5)->setTime(13, 0),
            'location' => 'Центральный парк',
            'max_participants' => $maxParticipants,
            'registration_starts_at' => now()->subDays(2),
            'registration_ends_at' => now()->addDays(3),
            'status' => EventStatus::RegistrationOpen,
            'version' => 1,
        ], $overrides));
    }

    private function createTeamWithMembers(string $name, User $captain, int $extraMembersCount = 1): Team
    {
        $team = Team::create([
            'name' => $name,
            'normalized_name' => mb_strtolower($name),
            'description' => 'Команда волонтёров',
            'captain_id' => $captain->id,
        ]);

        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $captain->id,
            'is_captain' => true,
            'joined_at' => now()->subDays(4),
        ]);

        for ($i = 0; $i < $extraMembersCount; $i++) {
            $member = User::factory()->create();
            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $member->id,
                'is_captain' => false,
                'joined_at' => now()->subDays(3),
            ]);
        }

        return $team;
    }

    public function test_captain_can_register_team_and_join_waitlist_when_full(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $direction = $this->createDirection();
        $event = $this->createOpenEvent($admin, $direction, 3);

        $captain1 = User::factory()->create();
        $team1 = $this->createTeamWithMembers('Команда Один', $captain1, 1);

        $this->actingAs($captain1)
            ->post(route('events.registrations.store', $event))
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('success');

        $reg1 = EventRegistration::where('event_id', $event->id)
            ->where('team_id', $team1->id)
            ->firstOrFail();

        $this->assertSame(RegistrationStatus::Confirmed, $reg1->status);
        $this->assertSame(2, (int) $reg1->participants_count);
        $this->assertCount(2, $reg1->members);

        $captain2 = User::factory()->create();
        $team2 = $this->createTeamWithMembers('Команда Два', $captain2, 1);

        $this->actingAs($captain2)
            ->post(route('events.registrations.store', $event), [
                'confirm_waitlist' => 0,
            ])
            ->assertSessionHasErrors('waitlist_required');

        $this->actingAs($captain2)
            ->post(route('events.registrations.store', $event), [
                'confirm_waitlist' => 1,
            ])
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('success');

        $reg2 = EventRegistration::where('event_id', $event->id)
            ->where('team_id', $team2->id)
            ->firstOrFail();

        $this->assertSame(RegistrationStatus::Waitlisted, $reg2->status);
        $this->assertSame(1, (int) $reg2->waitlist_position);
    }

    public function test_captain_cancellation_promotes_waitlist_and_admin_can_mark_attendance(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $direction = $this->createDirection();
        $event = $this->createOpenEvent($admin, $direction, 2);

        $captain1 = User::factory()->create();
        $team1 = $this->createTeamWithMembers('Альфа', $captain1, 1);

        $captain2 = User::factory()->create();
        $team2 = $this->createTeamWithMembers('Бета', $captain2, 1);

        $reg1 = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team1->id,
            'registered_by' => $captain1->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now()->subHour(),
        ]);

        foreach ($team1->activeMembers as $m) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg1->id,
                'user_id' => $m->user_id,
            ]);
        }

        $reg2 = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team2->id,
            'registered_by' => $captain2->id,
            'status' => RegistrationStatus::Waitlisted,
            'participants_count' => 2,
            'waitlist_position' => 1,
        ]);

        foreach ($team2->activeMembers as $m) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg2->id,
                'user_id' => $m->user_id,
            ]);
        }

        $this->actingAs($captain1)
            ->post(route('registrations.cancel', $reg1), [
                'reason' => 'Не смогли собраться в нужный день',
            ])
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('success');

        $reg1->refresh();
        $reg2->refresh();

        $this->assertSame(RegistrationStatus::CancelledByTeam, $reg1->status);
        $this->assertSame(RegistrationStatus::Confirmed, $reg2->status);
        $this->assertNull($reg2->waitlist_position);

        $event->update([
            'status' => EventStatus::Completed,
            'registration_starts_at' => now()->subDays(2),
            'registration_ends_at' => now()->subHours(6),
            'starts_at' => now()->subHours(5),
            'ends_at' => now()->subHours(2),
        ]);

        $reg2->load('members');
        $firstMember = $reg2->members->first();
        $this->assertNotNull($firstMember);

        $this->actingAs($admin)
            ->post(route('events.registrations.attendance', [$event, $reg2]), [
                'attended' => [$firstMember->id],
            ])
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('success');

        $firstMember->refresh();
        $secondMember = $reg2->members->skip(1)->first();
        $this->assertTrue((bool) $firstMember->attended);
        if ($secondMember) {
            $secondMember->refresh();
            $this->assertFalse((bool) $secondMember->attended);
        }
    }

    public function test_team_registration_smaller_than_min_team_size_is_rejected(): void
    {
        config(['ecocity.min_team_size' => 2]);

        $admin = User::factory()->admin()->create();
        $direction = $this->createDirection();
        $event = $this->createOpenEvent($admin, $direction, 10);

        $captain = User::factory()->create();
        $this->createTeamWithMembers('Соло-Команда', $captain, 0);

        $this->actingAs($captain)
            ->post(route('events.registrations.store', $event))
            ->assertSessionHasErrors('registration');
    }

    public function test_registration_after_registration_ends_at_with_open_status_is_rejected_without_scheduler(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = $this->createDirection();
        $event = $this->createOpenEvent($admin, $direction, 10, [
            'status' => EventStatus::RegistrationOpen,
            'registration_starts_at' => now()->subDays(2),
            'registration_ends_at' => now()->subMinute(),
        ]);

        $captain = User::factory()->create();
        $this->createTeamWithMembers('Опоздавшая команда', $captain, 1);

        $this->actingAs($captain)
            ->post(route('events.registrations.store', $event))
            ->assertSessionHasErrors('registration');
    }
}
