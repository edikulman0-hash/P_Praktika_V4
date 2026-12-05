<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\PreferredTime;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Models\ActivityDirection;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\EventStatusHistory;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\VolunteerApplication;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public const INVITE_ACTIVE_TOKEN = 'TESTINVITE0000000000000000000000000000001';

    public const INVITE_EXPIRED_TOKEN = 'TESTINVITE0000000000000000000000000000002';

    public function run(): void
    {
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $nowLocal = CarbonImmutable::now($tz);
        $nowUtc = $nowLocal->utc();

        $atAlmaty = fn (int $daysOffset, int $hour = 10, int $minute = 0): CarbonImmutable => $nowLocal
            ->addDays($daysOffset)
            ->setTime($hour, $minute, 0)
            ->utc();

        // 1. Направления деятельности
        $directionsData = [
            [
                'slug' => 'parks',
                'title' => 'Уборка парков и скверов',
                'description' => 'Очищаем зелёные зоны от мусора, листвы и сухих веток, благоустраиваем аллеи и места отдыха.',
                'icon' => 'tree',
                'sort_order' => 1,
            ],
            [
                'slug' => 'rivers',
                'title' => 'Очистка берегов водоёмов',
                'description' => 'Собираем пластик и бытовой мусор на берегах рек и озёр, передаём вторсырьё на переработку.',
                'icon' => 'water',
                'sort_order' => 2,
            ],
            [
                'slug' => 'streets',
                'title' => 'Уборка городских улиц',
                'description' => 'Приводим в порядок дворы, улицы, тротуары, остановки и общественные пространства.',
                'icon' => 'broom',
                'sort_order' => 3,
            ],
            [
                'slug' => 'greening',
                'title' => 'Озеленение территорий',
                'description' => 'Высаживаем саженцы деревьев, кустарники и цветы, ухаживаем за городскими посадками.',
                'icon' => 'sprout',
                'sort_order' => 4,
            ],
        ];

        $directions = [];
        foreach ($directionsData as $item) {
            $directions[$item['slug']] = ActivityDirection::create($item);
        }

        // 2. Пользователи (Приложение А.1)
        $admin1 = new User([
            'name' => 'Администратор EcoCity',
            'email' => 'admin@ecocity.wsk',
            'phone' => '+77000000001',
            'password' => Hash::make('adminpass'),
        ]);
        $admin1->role = UserRole::Admin;
        $admin1->email_verified_at = $nowUtc;
        $admin1->created_at = $atAlmaty(-90, 9, 0);
        $admin1->save();

        $admin2 = new User([
            'name' => 'Второй администратор',
            'email' => 'admin2@ecocity.wsk',
            'phone' => '+77000000002',
            'password' => Hash::make('adminpass2'),
        ]);
        $admin2->role = UserRole::Admin;
        $admin2->email_verified_at = $nowUtc;
        $admin2->created_at = $atAlmaty(-85, 9, 0);
        $admin2->save();

        $names = [
            1 => 'Айгерим Садыкова',
            2 => 'Данияр Нурланов',
            3 => 'Мадина Касымова',
            4 => 'Арман Сулейменов',
            5 => 'Алина Бекова',
            6 => 'Тимур Жумабаев',
            7 => 'Динара Алимова',
            8 => 'Руслан Омаров',
            9 => 'Жанар Искакова',
            10 => 'Ерлан Сериков',
            11 => 'Камила Тажибаева',
            12 => 'Санжар Ахметов',
            13 => 'Асель Кенжебаева',
            14 => 'Нурсултан Болатов',
            15 => 'Аружан Маратова',
            16 => 'Бауыржан Тулегенов',
            17 => 'Сауле Досмагамбетова',
            18 => 'Ильяс Калиев',
            19 => 'Гульмира Рахимова',
            20 => 'Азамат Есенов',
            21 => 'Зарина Мухамедова',
            22 => 'Олжас Смагулов',
            23 => 'Амина Даулетова',
            24 => 'Кайрат Нургалиев',
            25 => 'Лейла Абишева',
            26 => 'Максат Жаксылыков',
            27 => 'Сабина Ибраева',
            28 => 'Алмас Токтаров',
            29 => 'Айдана Кожахметова',
            30 => 'Бекзат Мусин',
        ];

        $userPasswordHash = Hash::make('userpass1');
        $users = [];

        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $user = new User([
                'name' => $names[$i],
                'email' => "user{$num}@ecocity.wsk",
                'phone' => sprintf('+7701%07d', 1000000 + $i),
                'password' => $userPasswordHash,
            ]);
            $user->role = UserRole::User;
            $user->email_verified_at = $nowUtc;
            $user->created_at = $atAlmaty(-60 + $i, 10, 0);

            if ($i === 29) {
                $user->must_change_password = true;
            }

            if ($i === 30) {
                $user->is_blocked = true;
                $user->blocked_reason = 'Нарушение правил сообщества';
                $user->blocked_at = $atAlmaty(-5, 14, 0);
            }

            $user->save();
            $users[$i] = $user;
        }

        // 3. Команды и участники (Приложение А.2)
        $createTeam = function (string $name, string $description, User $captain, array $memberIndices, CarbonImmutable $createdAt) use ($users): Team {
            $team = Team::create([
                'name' => $name,
                'normalized_name' => mb_strtolower(trim($name)),
                'description' => $description,
                'captain_id' => $captain->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            foreach ($memberIndices as $idx => $joinedAt) {
                $memberUser = $users[$idx];
                TeamMember::create([
                    'team_id' => $team->id,
                    'user_id' => $memberUser->id,
                    'is_captain' => $memberUser->id === $captain->id,
                    'joined_at' => $joinedAt,
                    'created_at' => $joinedAt,
                    'updated_at' => $joinedAt,
                ]);
            }

            return $team;
        };

        $teamGreenPatrol = $createTeam(
            'Зелёный патруль',
            'Активная команда волонтёров Астаны. Регулярно участвуем в уборке парков и набережной реки Есиль.',
            $users[1],
            [
                1 => $atAlmaty(-40, 10, 0),
                2 => $atAlmaty(-40, 10, 15),
                3 => $atAlmaty(-40, 10, 30),
                4 => $atAlmaty(-40, 11, 0),
                5 => $atAlmaty(-10, 12, 0),
            ],
            $atAlmaty(-40, 10, 0),
        );

        $teamCleanShore = $createTeam(
            'Чистый берег',
            'Специализируемся на очистке берегов рек и водоёмов от пластика и бытовых отходов.',
            $users[6],
            [
                6 => $atAlmaty(-45, 9, 0),
                7 => $atAlmaty(-44, 11, 0),
                8 => $atAlmaty(-44, 12, 0),
                9 => $atAlmaty(-43, 14, 0),
                10 => $atAlmaty(-42, 15, 0),
                11 => $atAlmaty(-41, 16, 0),
                12 => $atAlmaty(-40, 17, 0),
            ],
            $atAlmaty(-45, 9, 0),
        );

        $teamEcoDesant = $createTeam(
            'Эко-десант',
            'Большая дружная команда студентов и молодых специалистов для масштабных субботников.',
            $users[13],
            [
                13 => $atAlmaty(-50, 9, 0),
                14 => $atAlmaty(-49, 10, 0),
                15 => $atAlmaty(-49, 11, 0),
                16 => $atAlmaty(-48, 12, 0),
                17 => $atAlmaty(-47, 13, 0),
                18 => $atAlmaty(-46, 14, 0),
                19 => $atAlmaty(-45, 15, 0),
                20 => $atAlmaty(-44, 16, 0),
            ],
            $atAlmaty(-50, 9, 0),
        );

        $teamLeafFall = $createTeam(
            'Листопад',
            'Команда по благоустройству скверов, парковых аллей и озеленению жилых кварталов.',
            $users[21],
            [
                21 => $atAlmaty(-35, 10, 0),
                22 => $atAlmaty(-34, 11, 0),
                23 => $atAlmaty(-33, 12, 0),
            ],
            $atAlmaty(-35, 10, 0),
        );

        $teamGardeners = $createTeam(
            'Городские садовники',
            'Высаживаем деревья и кустарники, заботимся о зелёном фонде города.',
            $users[24],
            [
                24 => $atAlmaty(-30, 10, 0),
                25 => $atAlmaty(-29, 11, 0),
            ],
            $atAlmaty(-30, 10, 0),
        );

        $teamSolo = $createTeam(
            'Одиночка',
            'Новая команда в процессе набора участников.',
            $users[26],
            [
                26 => $atAlmaty(-5, 10, 0),
            ],
            $atAlmaty(-5, 10, 0),
        );

        // Расформированная команда «Старая гвардия» (в D-30, ранее состоял user27)
        $teamOldGuard = Team::create([
            'name' => 'Старая гвардия',
            'normalized_name' => mb_strtolower('Старая гвардия'),
            'description' => 'Историческая команда первого сезона экологических акций.',
            'captain_id' => $users[27]->id,
            'disbanded_at' => $atAlmaty(-30, 18, 0),
            'created_at' => $atAlmaty(-80, 10, 0),
            'updated_at' => $atAlmaty(-30, 18, 0),
        ]);

        TeamMember::create([
            'team_id' => $teamOldGuard->id,
            'user_id' => $users[27]->id,
            'is_captain' => false,
            'joined_at' => $atAlmaty(-80, 10, 0),
            'left_at' => $atAlmaty(-30, 18, 0),
            'leave_reason' => 'Команда расформирована',
            'created_at' => $atAlmaty(-80, 10, 0),
            'updated_at' => $atAlmaty(-30, 18, 0),
        ]);

        // 4. Мероприятия 1–8 (Приложение А.3)
        $event1 = Event::create([
            'direction_id' => $directions['parks']->id,
            'created_by' => $admin1->id,
            'title' => 'Субботник в Центральном парке',
            'description' => "Уборка центральных аллей, газонов и зон отдыха в Центральном парке.\nСоберём бытовой мусор, сухую листву и ветки, подготовим территорию к летнему сезону.\nПерчатки, мешки и инвентарь выдаются организаторами перед стартом.",
            'starts_at' => $atAlmaty(7, 10, 0),
            'ends_at' => $atAlmaty(7, 14, 0),
            'location' => 'Центральный парк, Астана',
            'max_participants' => 20,
            'registration_starts_at' => $atAlmaty(-5, 9, 0),
            'registration_ends_at' => $atAlmaty(5, 18, 0),
            'status' => EventStatus::RegistrationOpen,
            'image_path' => 'assets/images/event-park.jpg',
        ]);

        $event2 = Event::create([
            'direction_id' => $directions['rivers']->id,
            'created_by' => $admin1->id,
            'title' => 'Очистка берега реки Есиль',
            'description' => "Очистим береговую линию реки Есиль от пластика и бытового мусора, который попадает в воду.\nСобранные отходы будут отсортированы по фракциям и переданы на переработку.",
            'starts_at' => $atAlmaty(7, 13, 0),
            'ends_at' => $atAlmaty(7, 17, 0),
            'location' => 'Набережная реки Есиль, Астана',
            'max_participants' => 15,
            'registration_starts_at' => $atAlmaty(-5, 9, 0),
            'registration_ends_at' => $atAlmaty(6, 18, 0),
            'status' => EventStatus::RegistrationOpen,
            'image_path' => 'assets/images/event-river.jpg',
        ]);

        $event3 = Event::create([
            'direction_id' => $directions['streets']->id,
            'created_by' => $admin1->id,
            'title' => 'Чистые улицы Старого города',
            'description' => "Уборка тротуаров, скверов и общественных пространств в исторической части города.\nРаботаем в составе команд по закреплённым секторам с последующим вывозом собранного мусора.",
            'starts_at' => $atAlmaty(12, 9, 0),
            'ends_at' => $atAlmaty(12, 12, 0),
            'location' => 'Улица Кенесары, Старый город, Астана',
            'max_participants' => 10,
            'registration_starts_at' => $atAlmaty(-3, 9, 0),
            'registration_ends_at' => $atAlmaty(10, 18, 0),
            'status' => EventStatus::RegistrationOpen,
            'image_path' => 'assets/images/event-street.jpg',
        ]);

        $event4 = Event::create([
            'direction_id' => $directions['greening']->id,
            'created_by' => $admin1->id,
            'title' => 'Высадка деревьев в сквере Победы',
            'description' => "Высаживаем саженцы лиственных и хвойных деревьев, оформляем лунки и выполняем первый полив.\nВесь посадочный материал и садовый инвентарь предоставляет команда EcoCity.",
            'starts_at' => $atAlmaty(2, 10, 0),
            'ends_at' => $atAlmaty(2, 15, 0),
            'location' => 'Сквер Победы, Астана',
            'max_participants' => 30,
            'registration_starts_at' => $atAlmaty(-10, 9, 0),
            'registration_ends_at' => $atAlmaty(-1, 18, 0),
            'status' => EventStatus::RegistrationClosed,
            'image_path' => 'assets/images/event-greening.jpg',
        ]);

        $event5 = Event::create([
            'direction_id' => $directions['rivers']->id,
            'created_by' => $admin1->id,
            'title' => 'Весенняя уборка набережной',
            'description' => "Весенняя экологическая акция по очистке набережной после таяния снега и мастер-класс по сортировке вторсырья.\nПо итогам мероприятия участникам начисляются волонтёрские часы.",
            'starts_at' => $atAlmaty(-20, 10, 0),
            'ends_at' => $atAlmaty(-20, 13, 0),
            'location' => 'Центральная набережная, Астана',
            'max_participants' => 25,
            'registration_starts_at' => $atAlmaty(-35, 9, 0),
            'registration_ends_at' => $atAlmaty(-22, 18, 0),
            'status' => EventStatus::Completed,
            'image_path' => 'assets/images/event-sorting.jpg',
        ]);

        $event6 = Event::create([
            'direction_id' => $directions['streets']->id,
            'created_by' => $admin1->id,
            'title' => 'Эко-марафон',
            'description' => 'Масштабный городской эко-марафон с раздельным сбором отходов по нескольким районам города.',
            'starts_at' => $atAlmaty(15, 8, 0),
            'ends_at' => $atAlmaty(15, 12, 0),
            'location' => 'Проспект Мангилик Ел, Астана',
            'max_participants' => 50,
            'registration_starts_at' => $atAlmaty(-10, 9, 0),
            'registration_ends_at' => $atAlmaty(10, 18, 0),
            'status' => EventStatus::Cancelled,
            'cancel_reason' => 'Неблагоприятный прогноз погоды: штормовое предупреждение',
            'image_path' => 'assets/images/about-team.jpg',
        ]);

        $event7 = Event::create([
            'direction_id' => $directions['greening']->id,
            'created_by' => $admin1->id,
            'title' => 'Озеленение школьного двора',
            'description' => 'Совместная акция со школьниками и волонтёрами по высадке кустарников и разбивке клумб на пришкольной территории.',
            'starts_at' => $atAlmaty(30, 10, 0),
            'ends_at' => $atAlmaty(30, 13, 0),
            'location' => 'Школа-лицей № 54, Астана',
            'max_participants' => 20,
            'registration_starts_at' => $atAlmaty(5, 9, 0),
            'registration_ends_at' => $atAlmaty(25, 18, 0),
            'status' => EventStatus::Draft,
            'image_path' => 'assets/images/event-greening.jpg',
        ]);

        $event8 = Event::create([
            'direction_id' => $directions['parks']->id,
            'created_by' => $admin1->id,
            'title' => 'Уборка лесопарка',
            'description' => "Очистка лесопарковой зоны от бытового мусора и валежника.\nРегистрация команд откроется за 23 дня до начала акции.",
            'starts_at' => $atAlmaty(25, 10, 0),
            'ends_at' => $atAlmaty(25, 14, 0),
            'location' => 'Зелёный пояс Астаны, участок № 3',
            'max_participants' => 40,
            'registration_starts_at' => $atAlmaty(2, 9, 0),
            'registration_ends_at' => $atAlmaty(20, 18, 0),
            'status' => EventStatus::RegistrationOpen,
            'image_path' => 'assets/images/event-park.jpg',
        ]);

        // 5. История статусов мероприятий (для 4, 5, 6 — Приложение А.4)
        $histories = [
            [$event4->id, null, 'draft', 'Создание мероприятия', $atAlmaty(-12, 10, 0)],
            [$event4->id, 'draft', 'registration_open', 'Открытие регистрации', $atAlmaty(-10, 9, 0)],
            [$event4->id, 'registration_open', 'registration_closed', 'Плановое закрытие регистрации', $atAlmaty(-1, 18, 0)],

            [$event5->id, null, 'draft', 'Создание мероприятия', $atAlmaty(-37, 10, 0)],
            [$event5->id, 'draft', 'registration_open', 'Открытие регистрации', $atAlmaty(-35, 9, 0)],
            [$event5->id, 'registration_open', 'registration_closed', 'Закрытие регистрации перед мероприятием', $atAlmaty(-22, 18, 0)],
            [$event5->id, 'registration_closed', 'completed', 'Мероприятие успешно проведено и завершено', $atAlmaty(-20, 14, 0)],

            [$event6->id, null, 'draft', 'Создание мероприятия', $atAlmaty(-12, 10, 0)],
            [$event6->id, 'draft', 'registration_open', 'Открытие регистрации', $atAlmaty(-10, 9, 0)],
            [$event6->id, 'registration_open', 'cancelled', 'Неблагоприятный прогноз погоды: штормовое предупреждение', $atAlmaty(-2, 12, 0)],
        ];

        foreach ($histories as [$eventId, $from, $to, $reason, $createdAt]) {
            EventStatusHistory::create([
                'event_id' => $eventId,
                'changed_by' => $admin1->id,
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'created_at' => $createdAt,
            ]);
        }

        // 6. Регистрации команд, снимок состава и отметки присутствия (Приложение А.3)
        $reg1a = EventRegistration::create([
            'event_id' => $event1->id,
            'team_id' => $teamGreenPatrol->id,
            'registered_by' => $users[1]->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 5,
            'confirmed_at' => $atAlmaty(-4, 11, 0),
        ]);
        foreach ([1, 2, 3, 4, 5] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg1a->id,
                'user_id' => $users[$uid]->id,
            ]);
        }

        $reg1b = EventRegistration::create([
            'event_id' => $event1->id,
            'team_id' => $teamCleanShore->id,
            'registered_by' => $users[6]->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 7,
            'confirmed_at' => $atAlmaty(-3, 14, 0),
        ]);
        foreach ([6, 7, 8, 9, 10, 11, 12] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg1b->id,
                'user_id' => $users[$uid]->id,
            ]);
        }

        $reg2 = EventRegistration::create([
            'event_id' => $event2->id,
            'team_id' => $teamEcoDesant->id,
            'registered_by' => $users[13]->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 8,
            'confirmed_at' => $atAlmaty(-4, 15, 0),
        ]);
        foreach ([13, 14, 15, 16, 17, 18, 19, 20] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg2->id,
                'user_id' => $users[$uid]->id,
            ]);
        }

        $reg3a = EventRegistration::create([
            'event_id' => $event3->id,
            'team_id' => $teamEcoDesant->id,
            'registered_by' => $users[13]->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 8,
            'confirmed_at' => $atAlmaty(-2, 10, 0),
        ]);
        foreach ([13, 14, 15, 16, 17, 18, 19, 20] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg3a->id,
                'user_id' => $users[$uid]->id,
            ]);
        }

        $reg3b = EventRegistration::create([
            'event_id' => $event3->id,
            'team_id' => $teamGreenPatrol->id,
            'registered_by' => $users[1]->id,
            'status' => RegistrationStatus::Waitlisted,
            'participants_count' => 5,
            'waitlist_position' => 1,
        ]);
        foreach ([1, 2, 3, 4, 5] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg3b->id,
                'user_id' => $users[$uid]->id,
            ]);
        }

        $reg4a = EventRegistration::create([
            'event_id' => $event4->id,
            'team_id' => $teamLeafFall->id,
            'registered_by' => $users[21]->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 3,
            'confirmed_at' => $atAlmaty(-8, 12, 0),
        ]);
        foreach ([21, 22, 23] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg4a->id,
                'user_id' => $users[$uid]->id,
            ]);
        }

        $reg4b = EventRegistration::create([
            'event_id' => $event4->id,
            'team_id' => $teamGardeners->id,
            'registered_by' => $users[24]->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 2,
            'confirmed_at' => $atAlmaty(-7, 15, 0),
        ]);
        foreach ([24, 25] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg4b->id,
                'user_id' => $users[$uid]->id,
            ]);
        }

        $reg5a = EventRegistration::create([
            'event_id' => $event5->id,
            'team_id' => $teamGreenPatrol->id,
            'registered_by' => $users[1]->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 4,
            'confirmed_at' => $atAlmaty(-28, 11, 0),
        ]);
        foreach ([1, 2, 3, 4] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg5a->id,
                'user_id' => $users[$uid]->id,
                'attended' => true,
                'marked_by' => $admin1->id,
                'marked_at' => $atAlmaty(-20, 14, 0),
            ]);
        }

        $reg5b = EventRegistration::create([
            'event_id' => $event5->id,
            'team_id' => $teamEcoDesant->id,
            'registered_by' => $users[13]->id,
            'status' => RegistrationStatus::Confirmed,
            'participants_count' => 8,
            'confirmed_at' => $atAlmaty(-27, 12, 0),
        ]);
        foreach ([13 => true, 14 => true, 15 => true, 16 => true, 17 => true, 18 => true, 19 => false, 20 => false] as $uid => $attended) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg5b->id,
                'user_id' => $users[$uid]->id,
                'attended' => $attended,
                'marked_by' => $admin1->id,
                'marked_at' => $atAlmaty(-20, 14, 0),
            ]);
        }

        $reg6 = EventRegistration::create([
            'event_id' => $event6->id,
            'team_id' => $teamCleanShore->id,
            'registered_by' => $users[6]->id,
            'status' => RegistrationStatus::CancelledByEvent,
            'participants_count' => 7,
            'confirmed_at' => $atAlmaty(-6, 10, 0),
            'cancelled_by' => $admin1->id,
            'cancelled_at' => $atAlmaty(-2, 12, 0),
            'cancel_reason' => 'Неблагоприятный прогноз погоды: штормовое предупреждение',
        ]);
        foreach ([6, 7, 8, 9, 10, 11, 12] as $uid) {
            EventRegistrationMember::create([
                'event_registration_id' => $reg6->id,
                'user_id' => $users[$uid]->id,
            ]);
        }

        // 7. Заявки на вступление в команды (Приложение А.2)
        TeamJoinRequest::create([
            'team_id' => $teamLeafFall->id,
            'user_id' => $users[27]->id,
            'message' => 'После расформирования прошлой команды ищу новый коллектив.',
            'status' => JoinRequestStatus::Pending,
        ]);

        TeamJoinRequest::create([
            'team_id' => $teamGreenPatrol->id,
            'user_id' => $users[28]->id,
            'message' => 'Хочу участвовать в уборках парков вместе с вашей командой!',
            'status' => JoinRequestStatus::Pending,
        ]);

        TeamJoinRequest::create([
            'team_id' => $teamEcoDesant->id,
            'user_id' => $users[28]->id,
            'message' => 'Готов помогать на крупных городских субботниках.',
            'status' => JoinRequestStatus::Pending,
        ]);

        // Отклонённая заявка: user29 -> «Чистый берег», отклонена в D - 2 часа
        $rejectedAt = $nowUtc->subHours(2);
        TeamJoinRequest::create([
            'team_id' => $teamCleanShore->id,
            'user_id' => $users[29]->id,
            'message' => 'Хочу присоединиться к вашей команде.',
            'status' => JoinRequestStatus::Rejected,
            'reviewed_by' => $users[6]->id,
            'reviewed_at' => $rejectedAt,
            'reject_reason' => 'Набор в команду временно приостановлен.',
            'created_at' => $rejectedAt->subHours(5),
            'updated_at' => $rejectedAt,
        ]);

        // 8. Приглашения команды «Чистый берег» (Приложение А.2)
        TeamInvitation::create([
            'team_id' => $teamCleanShore->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', self::INVITE_ACTIVE_TOKEN),
            'expires_at' => $atAlmaty(3, 18, 0),
            'max_uses' => 5,
            'uses_count' => 0,
        ]);

        TeamInvitation::create([
            'team_id' => $teamCleanShore->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', self::INVITE_EXPIRED_TOKEN),
            'expires_at' => $atAlmaty(-2, 18, 0),
            'max_uses' => 5,
            'uses_count' => 0,
        ]);

        // 9. Предварительные заявки волонтёров (Приложение А.4)
        VolunteerApplication::create([
            'full_name' => 'Алия Нурмагамбетова',
            'email' => 'aliya.volunteer@example.kz',
            'phone' => '+77051112233',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['parks']->id,
            'preferred_time' => PreferredTime::WeekendsMorning,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        VolunteerApplication::create([
            'full_name' => 'Рустем Каримов',
            'email' => 'rustem.team@example.kz',
            'phone' => '+77052223344',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Листопад',
            'direction_id' => $directions['streets']->id,
            'preferred_time' => PreferredTime::WeekendsAfternoon,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        VolunteerApplication::create([
            'full_name' => 'Дина Серикбаева',
            'email' => 'dina.newfaces@example.kz',
            'phone' => '+77053334455',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Новые лица',
            'direction_id' => $directions['greening']->id,
            'preferred_time' => PreferredTime::WeekdaysEvening,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Pending,
        ]);

        VolunteerApplication::create([
            'full_name' => $users[29]->name,
            'email' => $users[29]->email,
            'phone' => $users[29]->phone,
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['rivers']->id,
            'preferred_time' => PreferredTime::WeekendsMorning,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Approved,
            'reviewed_by' => $admin1->id,
            'reviewed_at' => $atAlmaty(-3, 14, 0),
            'created_user_id' => $users[29]->id,
        ]);

        VolunteerApplication::create([
            'full_name' => 'Тестовый Заявитель',
            'email' => 'rejected.applicant@example.kz',
            'phone' => '+77059998877',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['parks']->id,
            'preferred_time' => PreferredTime::WeekdaysMorning,
            'personal_data_agreed' => true,
            'status' => VolunteerApplicationStatus::Rejected,
            'reviewed_by' => $admin1->id,
            'reviewed_at' => $atAlmaty(-4, 16, 0),
            'reject_reason' => 'Указаны некорректные контактные данные для связи.',
        ]);

        // 10. Уведомления для user01 (2 непрочитанных и 1 прочитанное — Приложение А.4)
        $notifications = [
            [
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\SystemEventNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $users[1]->id,
                'data' => json_encode([
                    'title' => 'Регистрация команды подтверждена',
                    'message' => 'Команда «Зелёный патруль» успешно зарегистрирована на мероприятие «Субботник в Центральном парке».',
                    'url' => '/events/'.$event1->id,
                ], JSON_UNESCAPED_UNICODE),
                'read_at' => $atAlmaty(-3, 12, 0),
                'created_at' => $atAlmaty(-4, 11, 5),
                'updated_at' => $atAlmaty(-3, 12, 0),
            ],
            [
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\SystemEventNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $users[1]->id,
                'data' => json_encode([
                    'title' => 'Команда добавлена в лист ожидания',
                    'message' => 'Команда «Зелёный патруль» поставлена в лист ожидания (позиция 1) на мероприятие «Чистые улицы Старого города».',
                    'url' => '/events/'.$event3->id,
                ], JSON_UNESCAPED_UNICODE),
                'read_at' => null,
                'created_at' => $atAlmaty(-2, 10, 5),
                'updated_at' => $atAlmaty(-2, 10, 5),
            ],
            [
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\SystemEventNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $users[1]->id,
                'data' => json_encode([
                    'title' => 'Новая заявка на вступление в команду',
                    'message' => 'Пользователь Алмас Токтаров подал заявку на вступление в команду «Зелёный патруль».',
                    'url' => '/teams/'.$teamGreenPatrol->id,
                ], JSON_UNESCAPED_UNICODE),
                'read_at' => null,
                'created_at' => $atAlmaty(-1, 15, 0),
                'updated_at' => $atAlmaty(-1, 15, 0),
            ],
        ];
        DB::table('notifications')->insert($notifications);

        // 11. Начальная запись в журнале аудита
        AuditLog::create([
            'user_id' => $admin1->id,
            'action' => 'event.status_changed',
            'auditable_type' => Event::class,
            'auditable_id' => $event6->id,
            'old_values' => ['status' => 'registration_open'],
            'new_values' => ['status' => 'cancelled', 'reason' => 'Неблагоприятный прогноз погоды: штормовое предупреждение'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'EcoCitySeeder/1.0',
            'created_at' => $atAlmaty(-2, 12, 0),
        ]);
    }
}
