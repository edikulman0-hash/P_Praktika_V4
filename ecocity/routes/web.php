<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventPublicController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\TeamJoinRequestController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('sitemap');
Route::get('/events', [EventPublicController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventPublicController::class, 'show'])->name('events.show');
Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer.show');
Route::post('/volunteer', [VolunteerController::class, 'store'])
    ->middleware('guest')
    ->name('volunteer.store');

Route::get('/invite/{token}', [TeamInvitationController::class, 'show'])->name('invites.show');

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

    // Команды
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::post('/teams/{team}/disband', [TeamController::class, 'disband'])->name('teams.disband');
    Route::post('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');
    Route::post('/teams/{team}/members/{user}/kick', [TeamController::class, 'kick'])->name('teams.members.kick');
    Route::post('/teams/{team}/transfer-captain', [TeamController::class, 'transferCaptain'])->name('teams.transfer-captain');

    // Заявки на вступление в команду
    Route::post('/teams/{team}/join-requests', [TeamJoinRequestController::class, 'store'])->name('teams.join-requests.store');
    Route::post('/join-requests/{joinRequest}/approve', [TeamJoinRequestController::class, 'approve'])->name('join-requests.approve');
    Route::post('/join-requests/{joinRequest}/reject', [TeamJoinRequestController::class, 'reject'])->name('join-requests.reject');
    Route::post('/join-requests/{joinRequest}/withdraw', [TeamJoinRequestController::class, 'withdraw'])->name('join-requests.withdraw');

    // Пригласительные ссылки
    Route::post('/teams/{team}/invitations', [TeamInvitationController::class, 'store'])->name('teams.invitations.store');
    Route::post('/invitations/{invitation}/revoke', [TeamInvitationController::class, 'revoke'])->name('invitations.revoke');
    Route::post('/invite/{token}/accept', [TeamInvitationController::class, 'accept'])->name('invites.accept');
});
