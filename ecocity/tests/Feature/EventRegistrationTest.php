<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\SiteStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EventRegistrationTest extends TestCase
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

    private function createDirection(): ActivityDirection
    {
        return ActivityDirection::create([
            'slug' => 'parks',
            'title' => 'Уборка парков и скверов',
            'description' => 'Описание направления',
            'icon' => 'tree',
            'sort_order' => 1,
        ]);
    }

    /**
     * @param  array<int, User>  $members
     */
    private function createTeamWithMembers(string $name, User $captain, array $members = []): Team
    {
        $team = Team::create([
            'name' => $name,
            'normalized_name' => mb_strtolower($name),
            'captain_id' => $captain->id,
        ]);

        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $captain->id,
            'is_captain' => true,
            'joined_at' => now(),
        ]);

        foreach ($members as $member) {
            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $member->id,
                'is_captain' => false,
                'joined_at' => now(),
            ]);
        }

        return $team;
    }

    public function test_captain_can_register_team_and_snapshot_is_created(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77010000001');
        $member1 = $this->createUser('Участник 1', 'm1@ecocity.wsk', '+77010000002');
        $member2 = $this->createUser('Участник 2', 'm2@ecocity.wsk', '+77010000003');
        $direction = $this->createDirection();

        $team = $this->createTeamWithMembers('Зелёный патруль', $captain, [$member1, $member2]);

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Субботник в парке',
            'description' => str_repeat('Подробное описание экологической акции в парке. ', 3),
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(3),
            'location' => 'Центральный парк',
            'max_participants' => 10,
            'registration_starts_at' => now()->subHour(),
            'registration_ends_at' => now()->addDays(4),
            'status' => EventStatus::RegistrationOpen,
        ]);

        // Обычный участник не может зарегистрировать команду
        $this->actingAs($member1)
            ->post(route('events.registrations.store', $event))
            ->assertForbidden();

        // Капитан регистрирует команду
        $this->actingAs($captain)
            ->post(route('events.registrations.store', $event))
            ->assertRedirect(route('events.show', $event));

        $reg = EventRegistration::where('event_id', $event->id)->where('team_id', $team->id)->firstOrFail();
        $this->assertEquals(RegistrationStatus::Confirmed, $reg->status);
        $this->assertEquals(3, $reg->participants_count);
        $this->assertDatabaseCount('event_registration_members', 3);

        // Повторная регистрация той же команды отклоняется
        $this->actingAs($captain)
            ->from(route('events.show', $event))
            ->post(route('events.registrations.store', $event))
            ->assertSessionHasErrors('registration');
    }

    public function test_registration_rejects_time_overlapping_events(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77010000011');
        $member = $this->createUser('Участник', 'm1@ecocity.wsk', '+77010000012');
        $direction = $this->createDirection();

        $this->createTeamWithMembers('Эко-десант', $captain, [$member]);

        $event1 = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Первая акция (10:00–14:00)',
            'description' => str_repeat('Описание первой экологической акции с пересечением. ', 3),
            'starts_at' => now()->addDays(7)->setTime(10, 0),
            'ends_at' => now()->addDays(7)->setTime(14, 0),
            'location' => 'Парк',
            'max_participants' => 20,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(6),
            'status' => EventStatus::RegistrationOpen,
        ]);

        $event2 = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Вторая акция (13:00–17:00)',
            'description' => str_repeat('Описание второй экологической акции с пересечением. ', 3),
            'starts_at' => now()->addDays(7)->setTime(13, 0),
            'ends_at' => now()->addDays(7)->setTime(17, 0),
            'location' => 'Набережная',
            'max_participants' => 20,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(6),
            'status' => EventStatus::RegistrationOpen,
        ]);

        $this->actingAs($captain)
            ->post(route('events.registrations.store', $event1))
            ->assertRedirect(route('events.show', $event1));

        $this->actingAs($captain)
            ->from(route('events.show', $event2))
            ->post(route('events.registrations.store', $event2))
            ->assertRedirect(route('events.show', $event2))
            ->assertSessionHasErrors('registration');
    }

    public function test_waitlist_fifo_skips_oversized_team_and_promotes_fitting_next_team(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $cap1 = $this->createUser('Капитан 1', 'c1@ecocity.wsk', '+77010000021');
        $mem1 = $this->createUser('Участник 1', 'u1@ecocity.wsk', '+77010000022');
        $cap2 = $this->createUser('Капитан 2', 'c2@ecocity.wsk', '+77010000023');
        $mem2a = $this->createUser('Участник 2а', 'u2a@ecocity.wsk', '+77010000024');
        $mem2b = $this->createUser('Участник 2б', 'u2b@ecocity.wsk', '+77010000025');
        $cap3 = $this->createUser('Капитан 3', 'c3@ecocity.wsk', '+77010000026');
        $mem3 = $this->createUser('Участник 3', 'u3@ecocity.wsk', '+77010000027');
        $direction = $this->createDirection();

        $team1 = $this->createTeamWithMembers('Команда 1 (2 чел)', $cap1, [$mem1]);
        $team2 = $this->createTeamWithMembers('Команда 2 (3 чел)', $cap2, [$mem2a, $mem2b]);
        $team3 = $this->createTeamWithMembers('Команда 3 (2 чел)', $cap3, [$mem3]);

        // Лимит 2 места: Команда 1 займёт оба места, Команда 2 (3 чел) и Команда 3 (2 чел) пойдут в лист ожидания
        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Акция с узкой квотой (2 места)',
            'description' => str_repeat('Описание акции для проверки алгоритма FIFO листа ожидания. ', 3),
            'starts_at' => now()->addDays(6),
            'ends_at' => now()->addDays(6)->addHours(3),
            'location' => 'Сквер',
            'max_participants' => 2,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(5),
            'status' => EventStatus::RegistrationOpen,
        ]);

        // 1. Команда 1 (2 чел) -> Confirmed
        $this->actingAs($cap1)->post(route('events.registrations.store', $event));
        $reg1 = EventRegistration::where('team_id', $team1->id)->firstOrFail();
        $this->assertEquals(RegistrationStatus::Confirmed, $reg1->status);

        // 2. Команда 2 (3 чел) -> без confirm_waitlist получает предупреждение, с confirm_waitlist=1 -> Waitlisted #1
        $this->actingAs($cap2)
            ->from(route('events.show', $event))
            ->post(route('events.registrations.store', $event))
            ->assertSessionHasErrors('waitlist_required');

        $this->actingAs($cap2)
            ->post(route('events.registrations.store', $event), ['confirm_waitlist' => '1'])
            ->assertRedirect(route('events.show', $event));

        $reg2 = EventRegistration::where('team_id', $team2->id)->firstOrFail();
        $this->assertEquals(RegistrationStatus::Waitlisted, $reg2->status);
        $this->assertEquals(1, $reg2->waitlist_position);

        // 3. Команда 3 (2 чел) -> Waitlisted #2
        $this->actingAs($cap3)
            ->post(route('events.registrations.store', $event), ['confirm_waitlist' => '1'])
            ->assertRedirect(route('events.show', $event));

        $reg3 = EventRegistration::where('team_id', $team3->id)->firstOrFail();
        $this->assertEquals(RegistrationStatus::Waitlisted, $reg3->status);
        $this->assertEquals(2, $reg3->waitlist_position);

        // 4. Команда 1 отменяет регистрацию -> освобождается 2 места -> Команда 2 (3 чел) пропускается, Команда 3 (2 чел) становится Confirmed!
        $this->actingAs($cap1)
            ->post(route('registrations.cancel', $reg1), ['reason' => 'Не сможем прийти'])
            ->assertRedirect(route('events.show', $event));

        $this->assertEquals(RegistrationStatus::CancelledByTeam, $reg1->fresh()->status);
        $this->assertEquals(RegistrationStatus::Waitlisted, $reg2->fresh()->status);
        $this->assertEquals(1, $reg2->fresh()->waitlist_position);
        $this->assertEquals(RegistrationStatus::Confirmed, $reg3->fresh()->status);
        $this->assertNull($reg3->fresh()->waitlist_position);
    }

    public function test_admin_can_exclude_team_and_mark_attendance_within_7_days(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $cap1 = $this->createUser('Капитан 1', 'c1@ecocity.wsk', '+77010000031');
        $mem1 = $this->createUser('Участник 1', 'u1@ecocity.wsk', '+77010000032');
        $cap2 = $this->createUser('Капитан 2', 'c2@ecocity.wsk', '+77010000033');
        $mem2 = $this->createUser('Участник 2', 'u2@ecocity.wsk', '+77010000034');
        $direction = $this->createDirection();

        $team1 = $this->createTeamWithMembers('Исключаемая команда', $cap1, [$mem1]);
        $team2 = $this->createTeamWithMembers('Участвующая команда', $cap2, [$mem2]);

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Прошедший субботник',
            'description' => str_repeat('Описание завершённого мероприятия для проверки посещаемости. ', 3),
            'starts_at' => now()->subDays(2)->setTime(10, 0),
            'ends_at' => now()->subDays(2)->setTime(13, 0),
            'location' => 'Берег реки',
            'max_participants' => 20,
            'registration_starts_at' => now()->subDays(10),
            'registration_ends_at' => now()->subDays(3),
            'status' => EventStatus::RegistrationClosed,
        ]);

        $reg1 = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team1->id,
            'registered_by' => $cap1->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now()->subDays(5),
        ]);

        $reg2 = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team2->id,
            'registered_by' => $cap2->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now()->subDays(5),
        ]);

        $snapCap2 = EventRegistrationMember::create(['event_registration_id' => $reg2->id, 'user_id' => $cap2->id]);
        $snapMem2 = EventRegistrationMember::create(['event_registration_id' => $reg2->id, 'user_id' => $mem2->id]);

        // Исключение первой команды администратором
        $this->actingAs($admin)
            ->post(route('registrations.exclude', $reg1), [
                'reason' => 'Неявка капитана на инструктаж перед акцией',
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertEquals(RegistrationStatus::ExcludedByAdmin, $reg1->fresh()->status);

        // Завершение мероприятия и отметка присутствия (пришёл только капитан, второй участник не пришёл)
        $event->update(['status' => EventStatus::Completed]);

        $this->actingAs($admin)
            ->post(route('events.registrations.attendance', [$event, $reg2]), [
                'attended' => [$snapCap2->id],
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertTrue($snapCap2->fresh()->attended);
        $this->assertFalse($snapMem2->fresh()->attended);

        $stats = app(SiteStatsService::class)->getStats();
        $this->assertEquals(1, $stats['attended_volunteers']);

        // По истечении 7 дней редактирование отметок блокируется
        $event->update(['registration_ends_at' => now()->subDays(9), 'starts_at' => now()->subDays(8)->subHours(3), 'ends_at' => now()->subDays(8)]);

        $this->actingAs($admin)
            ->from(route('events.show', $event))
            ->post(route('events.registrations.attendance', [$event, $reg2]), [
                'attended' => [$snapCap2->id, $snapMem2->id],
            ])
            ->assertSessionHasErrors('attendance');
    }
}
