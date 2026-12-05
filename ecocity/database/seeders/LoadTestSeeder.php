<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        if (ActivityDirection::count() === 0) {
            $this->call(DemoDataSeeder::class);
        }

        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $nowLocal = CarbonImmutable::now($tz);
        $nowUtc = $nowLocal->utc();
        $passwordHash = Hash::make('loadpass1');
        $directionIds = ActivityDirection::pluck('id')->all();
        $adminId = User::where('role', UserRole::Admin)->value('id');

        // 1. 2000 пользователей
        for ($chunk = 0; $chunk < 4; $chunk++) {
            $rows = [];
            for ($i = 1; $i <= 500; $i++) {
                $seq = $chunk * 500 + $i;
                $rows[] = [
                    'name' => "Волонтёр Нагрузки #{$seq}",
                    'email' => "load_user_{$seq}@ecocity.wsk",
                    'phone' => sprintf('+7777%07d', $seq),
                    'role' => UserRole::User->value,
                    'is_blocked' => false,
                    'must_change_password' => false,
                    'email_verified_at' => $nowUtc,
                    'password' => $passwordHash,
                    'created_at' => $nowUtc,
                    'updated_at' => $nowUtc,
                ];
            }
            User::insert($rows);
        }

        $userIds = User::where('email', 'like', 'load_user_%')->orderBy('id')->pluck('id')->all();

        // 2. 300 команд (по 5 участников = 1500 пользователей в командах)
        $teamIds = [];
        for ($t = 0; $t < 300; $t++) {
            $captainId = $userIds[$t * 5];
            $name = 'Эко-команда #'.($t + 1);
            $team = Team::create([
                'name' => $name,
                'normalized_name' => mb_strtolower($name),
                'description' => "Описание тестовой команды #{$t} для нагрузочного тестирования.",
                'captain_id' => $captainId,
            ]);
            $teamIds[] = $team->id;

            $members = [];
            for ($m = 0; $m < 5; $m++) {
                $uid = $userIds[$t * 5 + $m];
                $members[] = [
                    'team_id' => $team->id,
                    'user_id' => $uid,
                    'is_captain' => $m === 0,
                    'joined_at' => $nowUtc->subDays(20),
                    'created_at' => $nowUtc,
                    'updated_at' => $nowUtc,
                ];
            }
            TeamMember::insert($members);
        }

        // 3. 200 мероприятий с регистрациями
        for ($e = 0; $e < 200; $e++) {
            $startsAt = $nowLocal->addDays(($e % 60) + 1)->setTime(10, 0)->utc();
            $event = Event::create([
                'direction_id' => $directionIds[$e % count($directionIds)],
                'created_by' => $adminId,
                'title' => 'Экологическая акция #'.($e + 1),
                'description' => str_repeat('Описание массового экологического мероприятия для проверки производительности списков. ', 3),
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addHours(3),
                'location' => 'Район Астаны, участок #'.($e + 1),
                'max_participants' => 25,
                'registration_starts_at' => $nowUtc->subDays(5),
                'registration_ends_at' => $startsAt->subHours(6),
                'status' => EventStatus::RegistrationOpen,
                'image_path' => 'assets/images/event-park.jpg',
            ]);

            $teamIndex = $e % 290;
            $team = Team::find($teamIds[$teamIndex]);
            EventRegistration::create([
                'event_id' => $event->id,
                'team_id' => $team->id,
                'registered_by' => $team->captain_id,
                'status' => RegistrationStatus::Confirmed,
                'participants_count' => 5,
                'confirmed_at' => $nowUtc->subDay(),
            ]);
        }
    }
}
