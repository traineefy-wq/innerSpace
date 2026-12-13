<?php

use App\Http\Controllers\Admin\AdminApiController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PaymentAdminController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\RecordsController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SiteSectionController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConsentController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\MoodCheckinController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\SafetyCheckController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\VoiceController;
use Illuminate\Support\Facades\Route;

/* ---------- Public pages ---------- */
Route::get('/', [PageController::class, 'landing'])->name('home');
Route::get('/help', [PageController::class, 'help'])->name('help');
foreach (['safety', 'privacy', 'terms', 'refund', 'disclaimer'] as $legal) {
    Route::get("/{$legal}", [PageController::class, 'legal'])->defaults('page', $legal)->name($legal);
}

Route::get('/topics', [ContentController::class, 'topicIndex'])->name('topics');
Route::get('/topics/{slug}', [ContentController::class, 'topic'])->where('slug', '[a-z0-9-]+')->name('topic');
Route::get('/exercises', [ContentController::class, 'exerciseIndex'])->name('exercises');
Route::get('/exercises/{slug}', [ContentController::class, 'exercise'])->where('slug', '[a-z0-9-]+')->name('exercise');
Route::get('/helplines', [ContentController::class, 'helplines'])->name('helplines');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);

/* ---------- Reminder email unsubscribe (signed links only) ---------- */
Route::get('/reminders/unsubscribe/{user}', [ReminderController::class, 'confirm'])->middleware('signed')->name('reminders.unsubscribe');
Route::post('/reminders/unsubscribe/{user}', [ReminderController::class, 'unsubscribe'])->middleware(['signed', 'throttle:auth']);

/* ---------- Auth ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/auth', [AuthController::class, 'show'])->name('login');
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:auth')->name('register');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:auth')->name('login.store');
    Route::post('/auth/forgot', [AuthController::class, 'forgot'])->middleware('throttle:auth')->name('password.email');
});
Route::get('/auth/update-password', [PasswordController::class, 'edit'])->name('password.edit');
Route::post('/auth/update-password', [PasswordController::class, 'update'])->middleware('throttle:auth')->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/* ---------- Authenticated pages ---------- */
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::get('/mood', [PageController::class, 'mood'])->name('mood');
    Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');
    Route::get('/session/{id}', [PageController::class, 'session'])->name('session');
    Route::get('/summary/{sessionId}', [PageController::class, 'summary'])->name('summary');
    Route::get('/history', [PageController::class, 'history'])->name('history');
    Route::get('/insights', [PageController::class, 'insights'])->name('insights');
    Route::get('/journal', [PageController::class, 'journal'])->name('journal');
    Route::get('/settings', [PageController::class, 'settings'])->name('settings');
});

/* ---------- Admin pages ---------- */
Route::get('/admin', DashboardController::class)->middleware('admin')->name('admin');
Route::middleware('admin')->prefix('admin')->group(function () {
    Route::get('/safety', [RecordsController::class, 'safety'])->middleware('admin.can:safety.view')->name('admin.safety');
    Route::get('/users', [RecordsController::class, 'users'])->middleware('admin.can:users.view')->name('admin.users');
    Route::get('/users/{user}', [UserController::class, 'show'])->middleware('admin.can:users.view')->name('admin.users.show');
    Route::patch('/users/{user}', [UserController::class, 'update'])->middleware('admin.can:users.manage')->name('admin.users.update');
    Route::post('/users/{user}/suspend', [UserController::class, 'suspend'])->middleware('admin.can:users.manage')->name('admin.users.suspend');
    Route::post('/users/{user}/restore', [UserController::class, 'restore'])->middleware('admin.can:users.manage')->name('admin.users.restore');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('admin.can:users.manage')->name('admin.users.destroy');
    Route::get('/sessions', [RecordsController::class, 'sessions'])->middleware('admin.can:sessions.view')->name('admin.sessions');
    Route::get('/payments', [RecordsController::class, 'payments'])->middleware('admin.can:payments.view')->name('admin.payments');
    Route::get('/payments/{payment}', [PaymentAdminController::class, 'show'])->middleware('admin.can:payments.view')->name('admin.payments.show');
    Route::post('/payments/{payment}/refund', [PaymentAdminController::class, 'refund'])->middleware('admin.can:payments.refund')->name('admin.payments.refund');
});
Route::middleware(['admin', 'admin.can:roles.manage'])->prefix('admin')->group(function () {
    Route::resource('roles', RoleController::class)->except('show')->names('admin.roles');
});
Route::middleware(['admin', 'admin.can:staff.manage'])->prefix('admin')->group(function () {
    Route::get('/staff', [StaffController::class, 'index'])->name('admin.staff');
    Route::post('/staff', [StaffController::class, 'store'])->name('admin.staff.store');
    Route::patch('/staff/{user}', [StaffController::class, 'update'])->name('admin.staff.update');
    Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('admin.staff.destroy');
});
Route::middleware(['admin', 'admin.can:plans.manage'])->prefix('admin')->group(function () {
    Route::resource('plans', PlanController::class)->except(['show', 'destroy'])->names('admin.plans');
    Route::post('/plans/{plan}/archive', [PlanController::class, 'archive'])->name('admin.plans.archive');
    Route::post('/plans/{plan}/restore', [PlanController::class, 'restore'])->name('admin.plans.restore');
    Route::resource('subscription-plans', SubscriptionPlanController::class)->except(['show'])->names('admin.subscription-plans');
});
Route::get('/admin/audit', [AuditController::class, 'index'])->middleware(['admin', 'admin.can:audit.view'])->name('admin.audit');
Route::get('/admin-access-denied', [PageController::class, 'adminDenied'])->middleware('auth')->name('admin.denied');

/* ---------- JSON API (session auth + CSRF via X-CSRF-TOKEN) ---------- */
Route::prefix('api')->middleware('no-store')->group(function () {
    // Public, throttled per IP.
    Route::post('/ai/safety-check', SafetyCheckController::class)->middleware('throttle:safety-check');

    Route::middleware('auth')->group(function () {
        Route::get('/me', [ProfileController::class, 'show']);
        Route::patch('/me', [ProfileController::class, 'update']);
        Route::post('/consent', [ConsentController::class, 'store']);

        Route::get('/mood-checkin', [MoodCheckinController::class, 'index']);
        Route::post('/mood-checkin', [MoodCheckinController::class, 'store']);

        Route::get('/sessions', [SessionController::class, 'index']);
        Route::post('/sessions', [SessionController::class, 'store']);
        Route::get('/sessions/{id}', [SessionController::class, 'show']);
        Route::post('/sessions/{id}/end', [SessionController::class, 'end']);

        Route::middleware('throttle:ai')->group(function () {
            Route::post('/ai/chat', [ChatController::class, 'store']);
            Route::post('/ai/transcribe', [VoiceController::class, 'transcribe']);
            Route::post('/ai/tts', [VoiceController::class, 'tts']);
        });

        Route::get('/payments', [PaymentController::class, 'index']);
        Route::post('/payments/create-order', [PaymentController::class, 'createOrder']);
        Route::post('/payments/verify', [PaymentController::class, 'verify']);
    });

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/stats', [AdminApiController::class, 'stats'])->middleware('admin.can:dashboard.view');
        Route::get('/users', [AdminApiController::class, 'users'])->middleware('admin.can:users.view');
        Route::get('/sessions', [AdminApiController::class, 'sessions'])->middleware('admin.can:sessions.view');
        Route::get('/payments', [AdminApiController::class, 'payments'])->middleware('admin.can:payments.view');
        Route::get('/safety-flags', [AdminApiController::class, 'safetyFlags'])->middleware('admin.can:safety.view');
    });
});

/* ---------- Razorpay webhook (signature-verified, CSRF-exempt) ---------- */
Route::post('/webhooks/razorpay', [PaymentController::class, 'webhook']);

Route::middleware(['admin', 'admin.can:media.manage'])->prefix('admin')->group(function () {
    Route::resource('media', MediaController::class)->only(['index', 'store', 'destroy'])->names('admin.media');
    Route::get('/site-sections', [SiteSectionController::class, 'index'])->name('admin.site-sections');
    Route::post('/site-sections/hero-mode', [SiteSectionController::class, 'heroMode'])->name('admin.site-sections.hero-mode');
    Route::post('/site-sections/announcement', [SiteSectionController::class, 'announcement'])->name('admin.site-sections.announcement');
    Route::post('/site-sections/{slot}', [SiteSectionController::class, 'update'])->name('admin.site-sections.update');
    Route::delete('/site-sections/{slot}', [SiteSectionController::class, 'reset'])->name('admin.site-sections.reset');
});
