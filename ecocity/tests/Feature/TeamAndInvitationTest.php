<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamAndInvitationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $name, string $email, string $phone, UserRole $role = UserRole::User): User
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => Hash::make('userpass1'),
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_team_name_uniqueness_ignores_case_and_extra_spaces(): void
    {
        $captain1 = $this->createUser('Капитан 1', 'cap1@ecocity.wsk', '+77011111101');
        $captain2 = $this->createUser('Капитан 2', 'cap2@ecocity.wsk', '+77011111102');

        $this->actingAs($captain1)
            ->post(route('teams.store'), [
                'name' => 'Зелёный патруль',
                'description' => 'Первая команда',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($captain2)
            ->from(route('teams.create'))
            ->post(route('teams.store'), [
                'name' => '  зелёный   ПАТРУЛЬ  ',
                'description' => 'Дубликат',
            ])
            ->assertRedirect(route('teams.create'))
            ->assertSessionHasErrors('name');
    }

    public function test_joining_team_cancels_other_pending_join_requests(): void
    {
        $capA = $this->createUser('Капитан А', 'capa@ecocity.wsk', '+77011111111');
        $capB = $this->createUser('Капитан Б', 'capb@ecocity.wsk', '+77011111112');
        $applicant = $this->createUser('Кандидат', 'app@ecocity.wsk', '+77011111113');

        $this->actingAs($capA)->post(route('teams.store'), ['name' => 'Команда Альфа']);
        $this->actingAs($capB)->post(route('teams.store'), ['name' => 'Команда Бета']);

        $teamA = Team::where('captain_id', $capA->id)->firstOrFail();
        $teamB = Team::where('captain_id', $capB->id)->firstOrFail();

        $this->actingAs($applicant)->post(route('teams.join-requests.store', $teamA), ['message' => 'В Альфу']);
        $this->actingAs($applicant)->post(route('teams.join-requests.store', $teamB), ['message' => 'В Бету']);

        $reqA = TeamJoinRequest::where('team_id', $teamA->id)->where('user_id', $applicant->id)->firstOrFail();
        $reqB = TeamJoinRequest::where('team_id', $teamB->id)->where('user_id', $applicant->id)->firstOrFail();

        $this->actingAs($capA)
            ->post(route('join-requests.approve', $reqA))
            ->assertRedirect(route('teams.show', $teamA));

        $this->assertEquals(JoinRequestStatus::Approved, $reqA->fresh()->status);
        $this->assertEquals(JoinRequestStatus::Cancelled, $reqB->fresh()->status);
    }

    public function test_captain_cannot_leave_with_other_members_and_solo_captain_disbands_team(): void
    {
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77011111121');
        $member = $this->createUser('Участник', 'mem@ecocity.wsk', '+77011111122');

        $this->actingAs($captain)->post(route('teams.store'), ['name' => 'Соло Тест']);
        $team = Team::where('captain_id', $captain->id)->firstOrFail();

        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $member->id,
            'is_captain' => false,
            'joined_at' => now(),
        ]);

        // Капитан не может выйти, пока есть второй участник
        $this->actingAs($captain)
            ->from(route('teams.show', $team))
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHasErrors('team');

        // Второй участник выходит
        $this->actingAs($member)
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.index'));

        // Теперь капитан остался один — при выходе команда расформировывается
        $this->actingAs($captain)
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.index'));

        $this->assertNotNull($team->fresh()->disbanded_at);
    }

    public function test_approve_join_request_blocked_when_event_capacity_exceeded_and_rolls_back(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77011111131');
        $member = $this->createUser('Участник', 'mem@ecocity.wsk', '+77011111132');
        $applicant = $this->createUser('Кандидат', 'app@ecocity.wsk', '+77011111133');

        $this->actingAs($captain)->post(route('teams.store'), ['name' => 'Полная команда']);
        $team = Team::where('captain_id', $captain->id)->firstOrFail();
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $member->id,
            'is_captain' => false,
            'joined_at' => now(),
        ]);

        $direction = ActivityDirection::create([
            'slug' => 'parks',
            'title' => 'Парки',
            'icon' => 'tree',
            'sort_order' => 1,
        ]);

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Акция на 2 места',
            'description' => 'Описание',
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(3),
            'location' => 'Парк',
            'max_participants' => 2,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(4),
            'status' => EventStatus::RegistrationOpen,
        ]);

        EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $captain->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now(),
        ]);

        $this->actingAs($applicant)->post(route('teams.join-requests.store', $team));
        $joinReq = TeamJoinRequest::where('team_id', $team->id)->where('user_id', $applicant->id)->firstOrFail();

        $this->actingAs($captain)
            ->from(route('teams.show', $team))
            ->post(route('join-requests.approve', $joinReq))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHasErrors('team');

        $this->assertEquals(JoinRequestStatus::Pending, $joinReq->fresh()->status);
        $this->assertDatabaseMissing('team_members', [
            'team_id' => $team->id,
            'user_id' => $applicant->id,
            'left_at' => null,
        ]);
    }

    public function test_member_cannot_leave_team_registered_for_closed_event(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77011111141');
        $member = $this->createUser('Участник', 'mem@ecocity.wsk', '+77011111142');

        $this->actingAs($captain)->post(route('teams.store'), ['name' => 'Закрытая регистрация']);
        $team = Team::where('captain_id', $captain->id)->firstOrFail();
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $member->id,
            'is_captain' => false,
            'joined_at' => now(),
        ]);

        $direction = ActivityDirection::create([
            'slug' => 'rivers',
            'title' => 'Реки',
            'icon' => 'water',
            'sort_order' => 1,
        ]);

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Мероприятие с закрытой регистрацией',
            'description' => 'Описание',
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(3),
            'location' => 'Набережная',
            'max_participants' => 10,
            'registration_starts_at' => now()->subDays(5),
            'registration_ends_at' => now()->subHour(),
            'status' => EventStatus::RegistrationClosed,
        ]);

        EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $captain->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now()->subDay(),
        ]);

        $this->actingAs($member)
            ->from(route('teams.show', $team))
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHasErrors('team');

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $member->id,
            'left_at' => null,
        ]);
    }

    public function test_invitations_enforce_expiry_max_uses_and_intended_redirect(): void
    {
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77011111151');
        $this->actingAs($captain)->post(route('teams.store'), ['name' => 'Приглашающие']);
        $team = Team::where('captain_id', $captain->id)->firstOrFail();

        $expiredToken = str_repeat('a', 41);
        TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $expiredToken),
            'expires_at' => now()->subHour(),
            'max_uses' => 5,
            'uses_count' => 0,
        ]);

        $exhaustedToken = str_repeat('b', 41);
        TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $exhaustedToken),
            'expires_at' => now()->addDay(),
            'max_uses' => 2,
            'uses_count' => 2,
        ]);

        $validToken = str_repeat('c', 41);
        TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $validToken),
            'expires_at' => now()->addDay(),
            'max_uses' => 5,
            'uses_count' => 0,
        ]);

        $this->get(route('invites.show', ['token' => $expiredToken]))->assertNotFound();
        $this->get(route('invites.show', ['token' => $exhaustedToken]))->assertNotFound();

        auth()->logout();

        // Гость открывает приглашение -> регистрируется -> возвращается на приглашение -> вступает
        $this->get(route('invites.show', ['token' => $validToken]))->assertOk()->assertSee('Приглашающие');
        $this->post(route('register.store'), [
            'name' => 'Новый по приглашению',
            'email' => 'invited@ecocity.wsk',
            'phone' => '+77011111159',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('invites.show', ['token' => $validToken]));

        $this->post(route('invites.accept', ['token' => $validToken]))
            ->assertRedirect(route('teams.show', $team));

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'left_at' => null,
        ]);
    }
}
