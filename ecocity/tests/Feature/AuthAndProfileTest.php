<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_duplicate_email_case_insensitively(): void
    {
        $existing = new User([
            'name' => 'Иван Петров',
            'email' => 'ivan@ecocity.wsk',
            'phone' => '+77011234567',
            'password' => Hash::make('secret123'),
        ]);
        $existing->role = UserRole::User;
        $existing->save();

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Другой Иван',
            'email' => 'IVAN@ECOCITY.WSK',
            'phone' => '+7 (701) 999-88-77',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_phone_in_different_formats_is_saved_normalized(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Алия Садыкова',
            'email' => 'aliya@ecocity.wsk',
            'phone' => '8 (702) 555-44-33',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('profile.show'));
        $this->assertDatabaseHas('users', [
            'email' => 'aliya@ecocity.wsk',
            'phone' => '+77025554433',
        ]);
    }

    public function test_blocked_user_cannot_login_and_sees_reason(): void
    {
        $blocked = new User([
            'name' => 'Заблокированный',
            'email' => 'blocked@ecocity.wsk',
            'phone' => '+77010000030',
            'password' => Hash::make('userpass1'),
        ]);
        $blocked->role = UserRole::User;
        $blocked->is_blocked = true;
        $blocked->blocked_reason = 'Нарушение правил сообщества';
        $blocked->save();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'blocked@ecocity.wsk',
            'password' => 'userpass1',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = new User([
            'name' => 'Тест Лимита',
            'email' => 'limit@ecocity.wsk',
            'phone' => '+77010000099',
            'password' => Hash::make('validpass1'),
        ]);
        $user->role = UserRole::User;
        $user->save();

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => 'limit@ecocity.wsk',
                'password' => 'wrongpass1',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'limit@ecocity.wsk',
            'password' => 'validpass1',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
