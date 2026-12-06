<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\PreferredTime;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Mail\SystemEventMail;
use App\Models\ActivityDirection;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\SystemEventNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private function createDirection(string $slug = 'parks', string $title = 'Уборка парков'): ActivityDirection
    {
        return ActivityDirection::create([
            'slug' => $slug,
            'title' => $title,
            'description' => 'Описание направления',
            'icon' => 'tree',
            'sort_order' => 1,
        ]);
    }

    public function test_non_admin_cannot_access_admin_pages_and_exports(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $direction = $this->createDirection();
        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Тестовое мероприятие',
            'description' => str_repeat('Описание экологического мероприятия для проверки прав доступа. ', 3),
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(3),
            'location' => 'Парк',
            'max_participants' => 15,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDay(),
            'status' => EventStatus::RegistrationOpen,
            'version' => 1,
        ]);

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('users.export'))->assertForbidden();
        $this->actingAs($user)->get(route('applications.index'))->assertForbidden();
        $this->actingAs($user)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.export'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.events.export', $event))->assertForbidden();
    }

    public function test_admin_can_block_unblock_and_export_users_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create([
            'name' => 'Иван Волонтер',
            'email' => 'ivan.vol@example.kz',
            'phone' => '+77015556677',
            'role' => UserRole::User,
            'is_blocked' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('users.block', $target), [
                'reason' => 'Нарушение правил платформы',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertTrue($target->is_blocked);
        $this->assertSame('Нарушение правил платформы', $target->blocked_reason);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user.blocked',
            'auditable_type' => User::class,
            'auditable_id' => $target->id,
        ]);

        $this->actingAs($target)
            ->get(route('profile.show'))
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->post(route('users.unblock', $target))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertFalse($target->is_blocked);
        $this->assertNull($target->blocked_reason);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user.unblocked',
            'auditable_type' => User::class,
            'auditable_id' => $target->id,
        ]);

        $response = $this->actingAs($admin)->get(route('users.export'));
        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('ivan.vol@example.kz', $content);
        $this->assertStringContainsString('Иван Волонтер', $content);
    }

    public function test_admin_approves_individual_and_team_volunteer_applications_and_rejects_one(): void
    {
        Mail::fake();
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $captain = User::factory()->create();
        $direction = $this->createDirection();

        $team = Team::create([
            'name' => 'Эко-Лидеры',
            'normalized_name' => 'эко-лидеры',
            'description' => 'Команда волонтёров',
            'captain_id' => $captain->id,
        ]);

        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $captain->id,
            'is_captain' => true,
            'joined_at' => now()->subDays(5),
        ]);

        $appIndividual = VolunteerApplication::create([
            'full_name' => 'Светлана Смирнова',
            'email' => 'svetlana@example.kz',
            'phone' => '+77011239876',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $direction->id,
            'preferred_time' => PreferredTime::WeekendsMorning,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->post(route('applications.approve', $appIndividual))
            ->assertRedirect(route('applications.index'))
            ->assertSessionHas('success');

        $appIndividual->refresh();
        $this->assertSame(VolunteerApplicationStatus::Approved, $appIndividual->status);
        $this->assertNotNull($appIndividual->created_user_id);

        $createdUser = User::find($appIndividual->created_user_id);
        $this->assertNotNull($createdUser);
        $this->assertTrue($createdUser->must_change_password);
        $this->assertSame(UserRole::User, $createdUser->role);

        Mail::assertQueued(SystemEventMail::class, fn (SystemEventMail $mail): bool => $mail->hasTo('svetlana@example.kz'));

        $appTeam = VolunteerApplication::create([
            'full_name' => 'Марат Оспанов',
            'email' => 'marat.team@example.kz',
            'phone' => '+77012223344',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Эко-Лидеры',
            'direction_id' => $direction->id,
            'preferred_time' => PreferredTime::WeekendsAfternoon,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->post(route('applications.approve', $appTeam))
            ->assertRedirect(route('applications.index'))
            ->assertSessionHas('success');

        $appTeam->refresh();
        $teamUser = User::find($appTeam->created_user_id);
        $this->assertNotNull($teamUser);

        $this->assertDatabaseHas('team_join_requests', [
            'team_id' => $team->id,
            'user_id' => $teamUser->id,
            'status' => JoinRequestStatus::Pending->value,
        ]);

        Notification::assertSentTo($captain, SystemEventNotification::class);

        $appReject = VolunteerApplication::create([
            'full_name' => 'Олег Тестов',
            'email' => 'oleg.reject@example.kz',
            'phone' => '+77019990011',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $direction->id,
            'preferred_time' => PreferredTime::WeekdaysEvening,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->post(route('applications.reject', $appReject), [
                'reason' => 'Неверно указан контактный номер телефона',
            ])
            ->assertRedirect(route('applications.index'))
            ->assertSessionHas('success');

        $appReject->refresh();
        $this->assertSame(VolunteerApplicationStatus::Rejected, $appReject->status);
        $this->assertSame('Неверно указан контактный номер телефона', $appReject->reject_reason);

        Mail::assertQueued(SystemEventMail::class, fn (SystemEventMail $mail): bool => $mail->hasTo('oleg.reject@example.kz'));
    }

    public function test_admin_can_view_audit_logs_and_reports_and_export_report_and_event_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $captain = User::factory()->create([
            'name' => 'Капитан Реки',
            'email' => 'captain.river@example.kz',
            'password' => Hash::make('password'),
        ]);
        $member = User::factory()->create([
            'name' => 'Участник Реки',
            'email' => 'member.river@example.kz',
        ]);
        $direction = $this->createDirection('rivers', 'Очистка рек');

        $team = Team::create([
            'name' => 'Речной дозор',
            'normalized_name' => 'речной дозор',
            'description' => 'Уборка водоёмов',
            'captain_id' => $captain->id,
        ]);

        TeamMember::create(['team_id' => $team->id, 'user_id' => $captain->id, 'is_captain' => true, 'joined_at' => now()->subDays(10)]);
        TeamMember::create(['team_id' => $team->id, 'user_id' => $member->id, 'is_captain' => false, 'joined_at' => now()->subDays(10)]);

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Очистка набережной для отчёта',
            'description' => str_repeat('Подробное описание экологического мероприятия. ', 4),
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDays(3)->addHours(3),
            'location' => 'Набережная',
            'max_participants' => 10,
            'registration_starts_at' => now()->subDays(10),
            'registration_ends_at' => now()->subDays(4),
            'status' => EventStatus::Completed,
            'version' => 1,
        ]);

        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $captain->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now()->subDays(6),
        ]);

        EventRegistrationMember::create([
            'event_registration_id' => $registration->id,
            'user_id' => $captain->id,
            'attended' => true,
            'marked_by' => $admin->id,
            'marked_at' => now()->subDays(3),
        ]);

        EventRegistrationMember::create([
            'event_registration_id' => $registration->id,
            'user_id' => $member->id,
            'attended' => false,
            'marked_by' => $admin->id,
            'marked_at' => now()->subDays(3),
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'event.status_changed',
            'auditable_type' => Event::class,
            'auditable_id' => $event->id,
            'old_values' => ['status' => 'registration_closed'],
            'new_values' => ['status' => 'completed'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('audit.index', ['user_id' => $admin->id, 'action' => 'event.status_changed']))
            ->assertOk()
            ->assertSee('event.status_changed');

        $this->actingAs($admin)
            ->get(route('reports.index', ['direction_id' => $direction->id]))
            ->assertOk()
            ->assertSee('Очистка набережной для отчёта')
            ->assertSee('Речной дозор');

        $csvResponse = $this->actingAs($admin)
            ->get(route('reports.export', ['type' => 'events', 'direction_id' => $direction->id]));

        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Очистка набережной для отчёта', $csvContent);

        $eventCsvResponse = $this->actingAs($admin)
            ->get(route('reports.events.export', $event));

        $eventCsvResponse->assertOk();
        $eventCsvContent = $eventCsvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $eventCsvContent);
        $this->assertStringContainsString('Очистка набережной для отчёта', $eventCsvContent);
        $this->assertStringContainsString('Речной дозор', $eventCsvContent);
        $this->assertStringContainsString('Капитан Реки', $eventCsvContent);
        $this->assertStringContainsString('Участник Реки', $eventCsvContent);
    }
}
