<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventManagementTest extends TestCase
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

    public function test_non_admin_cannot_manage_events_or_view_drafts(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $user = $this->createUser('Волонтёр', 'user@ecocity.wsk', '+77010000001');
        $direction = $this->createDirection();

        $draft = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Черновик субботника',
            'description' => str_repeat('Подробное описание будущего экологического мероприятия. ', 3),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(3),
            'location' => 'Центральный парк',
            'max_participants' => 20,
            'registration_starts_at' => now()->addDay(),
            'registration_ends_at' => now()->addDays(9),
            'status' => EventStatus::Draft,
        ]);

        $this->actingAs($user)->get(route('events.create'))->assertForbidden();
        $this->actingAs($user)->get(route('events.edit', $draft))->assertForbidden();
        $this->actingAs($user)->get(route('events.show', $draft))->assertNotFound();
        $this->actingAs($user)
            ->post(route('events.status', $draft), ['status' => EventStatus::RegistrationOpen->value])
            ->assertForbidden();
    }

    public function test_admin_can_create_event_with_gd_webp_image_and_publish(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $direction = $this->createDirection();
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');

        $image = UploadedFile::fake()->image('poster.jpg', 1000, 600);

        $response = $this->actingAs($admin)->post(route('events.store'), [
            'title' => 'Большой весенний субботник',
            'direction_id' => $direction->id,
            'description' => str_repeat('Уборка парковой зоны, сбор листвы и раздельный сбор пластика. ', 3),
            'starts_at' => now($tz)->addDays(7)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'ends_at' => now($tz)->addDays(7)->setTime(13, 0)->format('Y-m-d\TH:i'),
            'location' => 'Центральный парк, Астана',
            'max_participants' => 30,
            'registration_starts_at' => now($tz)->subHour()->format('Y-m-d\TH:i'),
            'registration_ends_at' => now($tz)->addDays(6)->setTime(18, 0)->format('Y-m-d\TH:i'),
            'image' => $image,
        ]);

        $event = Event::firstOrFail();
        $response->assertRedirect(route('events.show', $event));
        $this->assertEquals(EventStatus::Draft, $event->status);
        $this->assertNotNull($event->image_path);

        $relativeFull = substr($event->image_path, strlen('storage/'));
        $relativeThumb = preg_replace('/\.webp$/', '_thumb.webp', $relativeFull);
        Storage::disk('public')->assertExists($relativeFull);
        Storage::disk('public')->assertExists($relativeThumb);

        // Публикация мероприятия (Draft -> RegistrationOpen)
        $this->actingAs($admin)
            ->post(route('events.status', $event), [
                'status' => EventStatus::RegistrationOpen->value,
                'reason' => 'Открытие набора команд',
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertEquals(EventStatus::RegistrationOpen, $event->fresh()->status);
    }

    #[DataProvider('invalidTransitionsProvider')]
    public function test_invalid_status_transitions_are_rejected(EventStatus $from, EventStatus $to): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $direction = $this->createDirection();

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Тест переходов статусов',
            'description' => str_repeat('Описание экологического мероприятия для проверки матрицы переходов. ', 2),
            'starts_at' => now()->subHours(5),
            'ends_at' => now()->subHours(2),
            'location' => 'Набережная',
            'max_participants' => 20,
            'registration_starts_at' => now()->subDays(5),
            'registration_ends_at' => now()->subHours(6),
            'status' => $from,
            'cancel_reason' => $from === EventStatus::Cancelled ? 'Причина отмены мероприятия' : null,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('events.show', $event))
            ->post(route('events.status', $event), [
                'status' => $to->value,
                'reason' => 'Тестовая причина длиной более десяти символов',
            ]);

        if (in_array($from, [EventStatus::Completed, EventStatus::Cancelled], true)) {
            $response->assertForbidden();
        } else {
            $response->assertRedirect(route('events.show', $event))
                ->assertSessionHasErrors('status');
        }

        $this->assertEquals($from, $event->fresh()->status);
    }

    /**
     * @return array<string, array{0: EventStatus, 1: EventStatus}>
     */
    public static function invalidTransitionsProvider(): array
    {
        return [
            'draft_to_closed' => [EventStatus::Draft, EventStatus::RegistrationClosed],
            'draft_to_completed' => [EventStatus::Draft, EventStatus::Completed],
            'open_to_completed' => [EventStatus::RegistrationOpen, EventStatus::Completed],
            'closed_to_draft' => [EventStatus::RegistrationClosed, EventStatus::Draft],
            'completed_to_open' => [EventStatus::Completed, EventStatus::RegistrationOpen],
            'completed_to_cancelled' => [EventStatus::Completed, EventStatus::Cancelled],
            'cancelled_to_draft' => [EventStatus::Cancelled, EventStatus::Draft],
            'cancelled_to_open' => [EventStatus::Cancelled, EventStatus::RegistrationOpen],
        ];
    }

    public function test_cannot_complete_event_before_ends_at(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $direction = $this->createDirection();

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Будущее закрытое мероприятие',
            'description' => str_repeat('Описание мероприятия, которое ещё не завершилось по времени. ', 2),
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(4),
            'location' => 'Парк',
            'max_participants' => 20,
            'registration_starts_at' => now()->subDays(3),
            'registration_ends_at' => now()->subHour(),
            'status' => EventStatus::RegistrationClosed,
        ]);

        $this->actingAs($admin)
            ->from(route('events.show', $event))
            ->post(route('events.status', $event), [
                'status' => EventStatus::Completed->value,
            ])
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHasErrors('status');

        $this->assertEquals(EventStatus::RegistrationClosed, $event->fresh()->status);
    }

    public function test_cancelling_event_requires_reason_and_cancels_all_active_registrations(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77010000011');
        $member = $this->createUser('Участник', 'mem@ecocity.wsk', '+77010000012');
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
            'title' => 'Эко-марафон',
            'description' => str_repeat('Описание городского эко-марафона с регистрацией команд. ', 2),
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(4),
            'location' => 'Проспект Мангилик Ел',
            'max_participants' => 30,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(4),
            'status' => EventStatus::RegistrationOpen,
        ]);

        $reg = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $captain->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => now(),
        ]);

        // Без причины отмена отклоняется
        $this->actingAs($admin)
            ->from(route('events.show', $event))
            ->post(route('events.status', $event), [
                'status' => EventStatus::Cancelled->value,
                'reason' => 'Коротко',
            ])
            ->assertSessionHasErrors('reason');

        // С корректной причиной отмена проходит и переводит регистрации в CancelledByEvent
        $this->actingAs($admin)
            ->post(route('events.status', $event), [
                'status' => EventStatus::Cancelled->value,
                'reason' => 'Штормовое предупреждение в день проведения акции',
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertEquals(EventStatus::Cancelled, $event->fresh()->status);
        $this->assertEquals(RegistrationStatus::CancelledByEvent, $reg->fresh()->status);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $captain->id]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $member->id]);
    }

    public function test_optimistic_lock_prevents_overwriting_concurrent_event_edit(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $direction = $this->createDirection();
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Исходное название акции',
            'description' => str_repeat('Описание акции для проверки оптимистической блокировки. ', 2),
            'starts_at' => now($tz)->addDays(8)->setTime(10, 0)->utc(),
            'ends_at' => now($tz)->addDays(8)->setTime(13, 0)->utc(),
            'location' => 'Сквер',
            'max_participants' => 20,
            'registration_starts_at' => now($tz)->subDay()->utc(),
            'registration_ends_at' => now($tz)->addDays(7)->utc(),
            'status' => EventStatus::Draft,
            'version' => 2,
        ]);

        $this->actingAs($admin)
            ->from(route('events.edit', $event))
            ->put(route('events.update', $event), [
                'version' => 1,
                'title' => 'Устаревшая правка',
                'direction_id' => $direction->id,
                'description' => str_repeat('Новое описание со старой версией документа. ', 2),
                'starts_at' => $event->starts_at->timezone($tz)->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at->timezone($tz)->format('Y-m-d\TH:i'),
                'location' => 'Новый адрес',
                'max_participants' => 25,
                'registration_starts_at' => $event->registration_starts_at->timezone($tz)->format('Y-m-d\TH:i'),
                'registration_ends_at' => $event->registration_ends_at->timezone($tz)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('events.edit', $event))
            ->assertSessionHasErrors('version');

        $this->assertEquals('Исходное название акции', $event->fresh()->title);
    }

    public function test_scheduler_command_closes_expired_registration_and_expires_waitlist(): void
    {
        $admin = $this->createUser('Админ', 'admin@ecocity.wsk', '+77000000001', UserRole::Admin);
        $captain = $this->createUser('Капитан', 'cap@ecocity.wsk', '+77010000021');
        $direction = $this->createDirection();

        $team = Team::create([
            'name' => 'Ожидающие',
            'normalized_name' => 'ожидающие',
            'captain_id' => $captain->id,
        ]);

        $event = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Акция с истёкшей регистрацией',
            'description' => str_repeat('Описание акции для проверки консольной команды планировщика. ', 2),
            'starts_at' => now()->addHours(5),
            'ends_at' => now()->addHours(8),
            'location' => 'Ботанический сад',
            'max_participants' => 10,
            'registration_starts_at' => now()->subDays(5),
            'registration_ends_at' => now()->subMinute(),
            'status' => EventStatus::RegistrationOpen,
        ]);

        $waitlistedReg = EventRegistration::create([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'registered_by' => $captain->id,
            'status' => RegistrationStatus::Waitlisted,
            'participants_count' => 4,
            'waitlist_position' => 1,
        ]);

        $this->artisan('events:close-registrations')->assertSuccessful();

        $this->assertEquals(EventStatus::RegistrationClosed, $event->fresh()->status);
        $this->assertEquals(RegistrationStatus::WaitlistExpired, $waitlistedReg->fresh()->status);
        $this->assertNull($waitlistedReg->fresh()->waitlist_position);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $captain->id]);
    }
}
