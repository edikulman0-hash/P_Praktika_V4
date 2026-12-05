<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicSiteAndVolunteerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_and_sitemap_work_and_hide_drafts(): void
    {
        $direction = ActivityDirection::create([
            'slug' => 'parks',
            'title' => 'Уборка парков',
            'description' => 'Описание направления',
            'icon' => 'tree',
            'sort_order' => 1,
        ]);

        $admin = new User([
            'name' => 'Админ',
            'email' => 'admin@ecocity.wsk',
            'phone' => '+77000000001',
            'password' => Hash::make('adminpass'),
        ]);
        $admin->role = UserRole::Admin;
        $admin->save();

        $published = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Открытый субботник',
            'description' => 'Описание открытого мероприятия.',
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(3),
            'location' => 'Центральный парк',
            'max_participants' => 20,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(4),
            'status' => EventStatus::RegistrationOpen,
        ]);

        $draft = Event::create([
            'direction_id' => $direction->id,
            'created_by' => $admin->id,
            'title' => 'Скрытый черновик',
            'description' => 'Черновик не виден гостям.',
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(3),
            'location' => 'Секретный парк',
            'max_participants' => 15,
            'registration_starts_at' => now()->addDays(2),
            'registration_ends_at' => now()->addDays(9),
            'status' => EventStatus::Draft,
        ]);

        $this->get(route('home'))->assertOk()->assertSee('Открытый субботник')->assertDontSee('Скрытый черновик');
        $this->get(route('about'))->assertOk()->assertSee('О компании EcoCity');
        $this->get(route('events.index'))->assertOk()->assertSee('Открытый субботник')->assertDontSee('Скрытый черновик');
        $this->get(route('events.show', $published))->assertOk()->assertSee('Открытый субботник');
        $this->get(route('events.show', $draft))->assertNotFound();

        $sitemap = $this->get(route('sitemap'));
        $sitemap->assertOk();
        $sitemap->assertSee(route('events.show', $published));
        $sitemap->assertDontSee(route('events.show', $draft));
    }

    public function test_guest_can_submit_volunteer_application_with_rate_limit(): void
    {
        $direction = ActivityDirection::create([
            'slug' => 'rivers',
            'title' => 'Очистка водоёмов',
            'description' => 'Описание',
            'icon' => 'water',
            'sort_order' => 1,
        ]);

        config(['ecocity.volunteer_form_rate_limit' => 2]);

        $payload = [
            'full_name' => 'Алия Нурмагамбетова',
            'email' => 'aliya@example.kz',
            'phone' => '8 (705) 111-22-33',
            'participation_format' => 'team',
            'team_name' => 'Зелёный патруль',
            'direction_id' => $direction->id,
            'preferred_time' => 'weekends_morning',
            'personal_data_agreed' => '1',
        ];

        $this->post(route('volunteer.store'), $payload)
            ->assertRedirect(route('volunteer.show'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('volunteer_applications', [
            'email' => 'aliya@example.kz',
            'phone' => '+77051112233',
            'team_name' => 'Зелёный патруль',
            'status' => 'pending',
        ]);

        $this->post(route('volunteer.store'), array_merge($payload, ['email' => 'second@example.kz']))
            ->assertRedirect(route('volunteer.show'))
            ->assertSessionHas('success');

        $this->from(route('volunteer.show'))
            ->post(route('volunteer.store'), array_merge($payload, ['email' => 'third@example.kz']))
            ->assertRedirect(route('volunteer.show'))
            ->assertSessionHasErrors('email');
    }
}
