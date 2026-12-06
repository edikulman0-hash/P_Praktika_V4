<?php

namespace Tests\Feature;

use App\Enums\ParticipationFormat;
use App\Enums\PreferredTime;
use App\Enums\VolunteerApplicationStatus;
use App\Models\ActivityDirection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteAndVolunteerTest extends TestCase
{
    use RefreshDatabase;

    private function createDirection(): ActivityDirection
    {
        return ActivityDirection::create([
            'slug' => 'parks',
            'title' => 'Уборка парков',
            'description' => 'Очистка зелёных территорий',
            'icon' => 'tree',
            'sort_order' => 1,
        ]);
    }

    public function test_volunteer_honeypot_ignores_bot_submission_and_rejects_duplicate_application(): void
    {
        $direction = $this->createDirection();

        // 1. Заполненный honeypot website возвращает успех, но не сохраняет заявку в БД
        $this->post(route('volunteer.store'), [
            'website' => 'https://spam-bot.example.com',
            'full_name' => 'Бот Спамер',
            'email' => 'bot.spam@example.kz',
            'phone' => '+77010001122',
            'participation_format' => ParticipationFormat::Individual->value,
            'direction_id' => $direction->id,
            'preferred_time' => PreferredTime::WeekendsMorning->value,
            'personal_data_agreed' => 1,
        ])->assertRedirect(route('volunteer.show'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('volunteer_applications', [
            'email' => 'bot.spam@example.kz',
        ]);

        // 2. Корректная заявка сохраняется
        $payload = [
            'website' => '',
            'full_name' => 'Алина Касымова',
            'email' => 'alina.vol@example.kz',
            'phone' => '+77013334455',
            'participation_format' => ParticipationFormat::Individual->value,
            'direction_id' => $direction->id,
            'preferred_time' => PreferredTime::WeekendsMorning->value,
            'personal_data_agreed' => 1,
        ];

        $this->post(route('volunteer.store'), $payload)
            ->assertRedirect(route('volunteer.show'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('volunteer_applications', [
            'email' => 'alina.vol@example.kz',
            'status' => VolunteerApplicationStatus::Pending->value,
        ]);

        // 3. Повторная заявка на тот же email со статусом pending отклоняется с ошибкой на email
        $this->post(route('volunteer.store'), $payload)
            ->assertSessionHasErrors('email');

        // 4. Заявка на email уже зарегистрированного пользователя отклоняется с ошибкой на email
        User::factory()->create([
            'email' => 'existing.user@example.kz',
        ]);

        $this->post(route('volunteer.store'), array_merge($payload, [
            'email' => 'existing.user@example.kz',
            'phone' => '+77016667788',
        ]))->assertSessionHasErrors('email');
    }
}
