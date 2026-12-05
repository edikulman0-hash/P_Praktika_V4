<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(array $data, Request $request): User
    {
        return DB::transaction(function () use ($data, $request): User {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
            ]);
            $user->role = UserRole::User;
            $user->is_blocked = false;
            $user->must_change_password = false;
            $user->save();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'user.registered',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'new_values' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 512, ''),
                'created_at' => now(),
            ]);

            Auth::login($user);
            $request->session()->regenerate();

            return $user;
        });
    }

    /**
     * @throws ValidationException
     */
    public function login(array $data, Request $request): User
    {
        $throttleKey = $this->throttleKey($data['email'], (string) $request->ip());
        $maxAttempts = (int) config('ecocity.login_max_attempts', 5);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('ecocity.messages.login_throttled', ['seconds' => $seconds]),
            ]);
        }

        /** @var User|null $user */
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => __('ecocity.messages.invalid_credentials'),
            ]);
        }

        if ($user->is_blocked) {
            RateLimiter::clear($throttleKey);
            $reason = $user->blocked_reason ?: 'не указана';

            throw ValidationException::withMessages([
                'email' => __('ecocity.messages.blocked_user', ['reason' => $reason]),
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        return $user;
    }

    public function updateProfile(User $user, array $data, Request $request): User
    {
        return DB::transaction(function () use ($user, $data, $request): User {
            $old = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ];

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);
            $user->save();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'user.profile_updated',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'old_values' => $old,
                'new_values' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 512, ''),
                'created_at' => now(),
            ]);

            return $user;
        });
    }

    public function updatePassword(User $user, string $newPassword, Request $request): void
    {
        DB::transaction(function () use ($user, $newPassword, $request): void {
            $user->password = Hash::make($newPassword);
            $user->must_change_password = false;
            $user->save();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'user.password_changed',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 512, ''),
                'created_at' => now(),
            ]);
        });
    }

    private function throttleKey(string $email, string $ip): string
    {
        return 'login:'.Str::transliterate(Str::lower($email)).'|'.$ip;
    }
}
