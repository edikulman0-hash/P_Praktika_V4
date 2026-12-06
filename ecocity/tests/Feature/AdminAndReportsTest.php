<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\ParticipationFormat;
use App\Enums\PreferredTime;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminAndReportsTest extends TestCase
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

    public function test_non_admin_receives_403_on_admin_pages(): void
    {
        $user = $this->createUser('Обычный волонтёр', 'vol@ecocity.wsk', '+77010000010');

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('applications.index'))->assertForbidden();
        $this->actingAs($user)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.export'))->assertForbidden();
        $this->actingAs($user)->get(route('users.export'))->assertForbidden();
    }

    public function test_user_can_view_and_mark_notifications_as_read(): void
    {
        Mail::fake();
        $user = $this->createUser('Волонтёр', 'notif@ecocity.wsk', '+77010000011');
        $notifier = app(NotificationService::class);

        $notifier->notify($user, 'Первое уведомление', 'Текст первого сообщения', '/events');
        $notifier->notify($user, 'Второе уведомление', 'Текст второго сообщения', '/teams');

        $this->assertEquals(2, $user->unreadNotifications()->count());

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Первое уведомление')
            ->assertSee('Второе уведомление');

        $firstId = $user->unreadNotifications()->firstOrFail()->id;

        $this->actingAs($user)
            ->post(route('notifications.read', $firstId))
            ->assertRedirect(route('notifications.index'));

        $this->assertEquals(1, $user->fresh()->unreadNotifications()->count());

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertEquals(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_admin_can_block_and_unblock_user_and_cannot_block_self_or_last_admin(): void
    {
        Mail::fake();
        $admin = $this->createUser('Единственный админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $user = $this->createUser('Нарушитель', 'bad@ecocity.wsk', '+77010000022');

        // Самоблокировка запрещена
        $this->actingAs($admin)
            ->from(route('users.index'))
            ->post(route('users.block', $admin), ['reason' => 'Попытка самоблокировки'])
            ->assertSessionHasErrors('user');

        // Блокировка обычного пользователя проходит и пишется в аудит
        $this->actingAs($admin)
            ->post(route('users.block', $user), ['reason' => 'Систематическое нарушение правил'])
            ->assertRedirect(route('users.index'));

        $this->assertTrue($user->fresh()->is_blocked);
        $this->assertEquals('Систематическое нарушение правил', $user->fresh()->blocked_reason);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user.blocked',
            'auditable_id' => $user->id,
        ]);

        // Разблокировка
        $this->actingAs($admin)
            ->post(route('users.unblock', $user))
            ->assertRedirect(route('users.index'));

        $this->assertFalse($user->fresh()->is_blocked);
        $this->assertNull($user->fresh()->blocked_reason);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user.unblocked',
            'auditable_id' => $user->id,
        ]);
    }

    public function test_admin_can_approve_and_reject_volunteer_applications(): void
    {
        Mail::fake();
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $direction = $this->createDirection();

        $appToApprove = VolunteerApplication::create([
            'full_name' => 'Алия Нурмагамбетова',
            'email' => 'aliya.new@example.kz',
            'phone' => '+77051112233',
            'participation_format' => ParticipationFormat::Individual,
            'direction_id' => $direction->id,
            'preferred_time' => PreferredTime::WeekendsMorning,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        $appToReject = VolunteerApplication::create([
            'full_name' => 'Тест Отклонения',
            'email' => 'reject.me@example.kz',
            'phone' => '+77059998877',
            'participation_format' => ParticipationFormat::Individual,
            'direction_id' => $direction->id,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        // Одобрение заявки создаёт пользователя с временным паролем
        $this->actingAs($admin)
            ->post(route('applications.approve', $appToApprove))
            ->assertRedirect(route('applications.index'))
            ->assertSessionHas('created_volunteer_credentials');

        $createdUser = User::where('email', 'aliya.new@example.kz')->firstOrFail();
        $this->assertTrue($createdUser->must_change_password);
        $this->assertEquals(VolunteerApplicationStatus::Approved, $appToApprove->fresh()->status);
        $this->assertEquals($createdUser->id, $appToApprove->fresh()->created_user_id);

        // Повторное одобрение той же заявки отклоняется
        $this->actingAs($admin)
            ->from(route('applications.index'))
            ->post(route('applications.approve', $appToApprove))
            ->assertSessionHasErrors('application');

        // Отклонение второй заявки с указанием причины
        $this->actingAs($admin)
            ->post(route('applications.reject', $appToReject), [
                'reason' => 'Некорректные контактные данные в анкете',
            ])
            ->assertRedirect(route('applications.index'));

        $this->assertEquals(VolunteerApplicationStatus::Rejected, $appToReject->fresh()->status);
        $this->assertEquals('Некорректные контактные данные в анкете', $appToReject->fresh()->reject_reason);
    }

    public function test_admin_can_view_audit_and_reports_and_export_csv_with_utf8_bom(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77010000031');
        $member = $this->createUser('Участник', 'mem@ecocity.wsk', '+77010000032');
        $direction = $this->createDirection();

        $team = Team::create([
            'name' => 'Зелёный патруль',
            'normalized_name' => 'зелёный патруль',
            'captain_id' => $captain->id,
        ]);
        TeamMember::create(['team_id' => $team->id, 'user_id' => $captain->id, 'is_captain' => true, 'joined_at' => now()]);
        TeamMember::create(['team_id' => $team->id, 'user_id' => $member->id, 'is_captain' => false, 'joined_at' => now()]);

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Итоговый субботник',
            'description' => str_repeat('Описание завершённого субботника для проверки отчётов. ', 2),
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDays(3)->addHours(3),
            'location' => 'Центральный парк',
            'max_participants' => 10,
            'registration_starts_at' => now()->subDays(10),
            'registration_ends_at' => now()->subDays(4),
            'status' => EventStatus::Completed,
        ]);

        $reg = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $captain->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now()->subDays(5),
        ]);

        EventRegistrationMember::create(['event_registration_id' => $reg->id, 'user_id' => $captain->id, 'attended' => true]);
        EventRegistrationMember::create(['event_registration_id' => $reg->id, 'user_id' => $member->id, 'attended' => false]);

        $this->actingAs($admin)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Журнал аудита действий');

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Отчётность платформы EcoCity')
            ->assertSee('Итоговый субботник')
            ->assertSee('Зелёный патруль');

        $csvResponse = $this->actingAs($admin)
            ->get(route('reports.export', ['type' => 'events']));

        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Итоговый субботник', $csvContent);
        $this->assertStringContainsString(';', $csvContent);
    }

    public function test_admin_can_export_users_csv_and_approve_team_application_creates_join_request(): void
    {
        $admin = $this->createUser('Админ', 'admin2@ecocity.wsk', '+77000000002', UserRole::Admin);
        $captain = $this->createUser('Капитан Леса', 'cap.forest@ecocity.wsk', '+77010000041');
        $direction = $this->createDirection();

        $team = Team::create([
            'name' => 'Лесной дозор',
            'normalized_name' => 'лесной дозор',
            'captain_id' => $captain->id,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $captain->id,
            'is_captain' => true,
            'joined_at' => now(),
        ]);

        $csvResponse = $this->actingAs($admin)->get(route('users.export', ['role' => 'user']));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Капитан Леса', $csvContent);

        $teamApp = VolunteerApplication::create([
            'full_name' => 'Данияр Сериков',
            'email' => 'daniyar.team@example.kz',
            'phone' => '+77057776655',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Лесной дозор',
            'direction_id' => $direction->id,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->post(route('applications.approve', $teamApp))
            ->assertRedirect(route('applications.index'));

        $createdUser = User::where('email', 'daniyar.team@example.kz')->firstOrFail();
        $this->assertDatabaseHas('team_join_requests', [
            'team_id' => $team->id,
            'user_id' => $createdUser->id,
            'status' => 'pending',
        ]);
    }
}
