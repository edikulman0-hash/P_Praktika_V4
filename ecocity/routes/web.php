<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home', [
        'directions' => ActivityDirection::orderBy('sort_order')->get(),
        'upcomingEvents' => Event::with('direction')
            ->where('status', 'registration_open')
            ->orderBy('starts_at')
            ->limit(3)
            ->get(),
        'stats' => [
            'volunteers' => User::where('role', 'user')->where('is_blocked', false)->count(),
            'teams' => Team::whereNull('disbanded_at')->count(),
            'events' => Event::whereIn('status', ['registration_open', 'registration_closed', 'completed'])->count(),
        ],
    ]);
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});
