<?php

use App\Http\Controllers\AdminAuditController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminVolunteerApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventAdminRegistrationController;
use App\Http\Controllers\EventManagementController;
use App\Http\Controllers\EventPublicController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\TeamJoinRequestController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

// Публичные страницы и SEO (Модуль A)
Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
Route::get('/events', [EventPublicController::class, 'index'])->name('events.index');
Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer.show');
Route::post('/volunteer', [VolunteerController::class, 'store'])->name('volunteer.store');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('sitemap');

// Аутентификация (Модуль B)
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

// Приглашения по токену (доступно гостям и авторизованным)
Route::get('/invite/{token}', [TeamInvitationController::class, 'show'])->name('invites.show');

// Защищённая зона для авторизованных пользователей
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Профиль и смена пароля (Модуль B)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Центр уведомлений (Модуль F)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Администрирование и отчётность (Модуль F)
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/export.csv', [AdminUserController::class, 'export'])->name('users.export');
    Route::post('/users/{user}/block', [AdminUserController::class, 'block'])->name('users.block');
    Route::post('/users/{user}/unblock', [AdminUserController::class, 'unblock'])->name('users.unblock');
    Route::get('/applications', [AdminVolunteerApplicationController::class, 'index'])->name('applications.index');
    Route::post('/applications/{application}/approve', [AdminVolunteerApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [AdminVolunteerApplicationController::class, 'reject'])->name('applications.reject');
    Route::get('/audit', [AdminAuditController::class, 'index'])->name('audit.index');
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/events/{event}.csv', [AdminReportController::class, 'exportEvent'])->name('reports.events.export');

    // Управление мероприятиями (администратор, Модуль D — /events/new строго до /events/{event})
    Route::get('/events/new', [EventManagementController::class, 'create'])->name('events.create');
    Route::post('/events', [EventManagementController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventManagementController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventManagementController::class, 'update'])->name('events.update');
    Route::post('/events/{event}/status', [EventManagementController::class, 'changeStatus'])->name('events.status');
    Route::delete('/events/{event}', [EventManagementController::class, 'destroy'])->name('events.destroy');

    // Регистрация команд на мероприятия и управление присутствием (Модуль E)
    Route::post('/events/{event}/registrations', [EventRegistrationController::class, 'store'])->name('events.registrations.store');
    Route::post('/registrations/{registration}/cancel', [EventRegistrationController::class, 'cancel'])->name('registrations.cancel');
    Route::post('/registrations/{registration}/exclude', [EventAdminRegistrationController::class, 'exclude'])->name('registrations.exclude');
    Route::post('/events/{event}/registrations/{registration}/attendance', [EventAdminRegistrationController::class, 'updateAttendance'])->name('events.registrations.attendance');

    // Команды, заявки, членство и приглашения (Модуль C)
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::post('/teams/{team}/disband', [TeamController::class, 'disband'])->name('teams.disband');

    // Заявки на вступление
    Route::post('/teams/{team}/join-requests', [TeamJoinRequestController::class, 'store'])->name('teams.join-requests.store');
    Route::post('/join-requests/{joinRequest}/approve', [TeamJoinRequestController::class, 'approve'])->name('join-requests.approve');
    Route::post('/join-requests/{joinRequest}/reject', [TeamJoinRequestController::class, 'reject'])->name('join-requests.reject');
    Route::post('/join-requests/{joinRequest}/withdraw', [TeamJoinRequestController::class, 'withdraw'])->name('join-requests.withdraw');

    // Членство и передача капитанства
    Route::post('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');
    Route::post('/teams/{team}/members/{user}/kick', [TeamController::class, 'kick'])->name('teams.members.kick');
    Route::post('/teams/{team}/transfer-captain', [TeamController::class, 'transferCaptain'])->name('teams.transfer-captain');

    // Приглашения
    Route::post('/teams/{team}/invitations', [TeamInvitationController::class, 'store'])->name('teams.invitations.store');
    Route::post('/invitations/{invitation}/revoke', [TeamInvitationController::class, 'revoke'])->name('invitations.revoke');
    Route::post('/invite/{token}/accept', [TeamInvitationController::class, 'accept'])->name('invites.accept');
});

// Страница конкретного мероприятия (строго после /events/new)
Route::get('/events/{event}', [EventPublicController::class, 'show'])->name('events.show');
