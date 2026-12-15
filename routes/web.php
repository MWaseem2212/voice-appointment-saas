<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ClinicController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TranscribeController;
use App\Http\Controllers\VoiceController;
use Illuminate\Support\Facades\Route;

/* ---------- public ---------- */

// Link sent on WhatsApp: the patient opens it without login
// Stripe calls this itself (no login, no CSRF; protected by the Stripe signature)
Route::post('/stripe/webhook', [BillingController::class, 'webhook'])->name('stripe.webhook');

Route::get('/a/{token}', [AppointmentController::class, 'publicShow'])->name('appointments.public');

// "/" sends everybody to the right place
Route::get('/', function () {
    $user = auth()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'dashboard');
})->name('home');

/* ---------- login / signup ---------- */

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/suspended', [AuthController::class, 'suspended'])->name('suspended');
});

/* ---------- clinic (each clinic only sees its own data) ---------- */

Route::middleware(['auth', 'clinic'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('appointments', AppointmentController::class);
    Route::post('/appointments/{appointment}/send', [AppointmentController::class, 'send'])->name('appointments.send');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::get('/billing/upgrade', [BillingController::class, 'upgrade'])->name('billing.upgrade');
    Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
    Route::get('/billing/success', [BillingController::class, 'success'])->name('billing.success');
    Route::get('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/whatsapp', [SettingsController::class, 'whatsapp'])->name('settings.whatsapp');
    Route::put('/settings/password', [SettingsController::class, 'password'])->name('settings.password');

    // Voice helpers (Groq)
    Route::post('/transcribe', [TranscribeController::class, 'transcribe'])->name('transcribe');
    Route::post('/romanize', [TranscribeController::class, 'romanize'])->name('romanize');
    Route::post('/voice/parse', [VoiceController::class, 'parse'])->name('voice.parse');
});

/* ---------- admin (the company) ---------- */

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('admin.settings');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('admin.settings.update');

    Route::resource('clinics', ClinicController::class)->only(['index', 'show', 'edit', 'update', 'destroy']);
    Route::post('/clinics/{id}/restore', [ClinicController::class, 'restore'])->name('clinics.restore');
    Route::post('/clinics/{clinic}/status', [ClinicController::class, 'status'])->name('clinics.status');
    Route::post('/clinics/{clinic}/whatsapp', [ClinicController::class, 'whatsapp'])->name('clinics.whatsapp');
    Route::post('/clinics/{clinic}/extend', [ClinicController::class, 'extend'])->name('clinics.extend');
    Route::post('/clinics/{clinic}/topup', [ClinicController::class, 'topup'])->name('clinics.topup');
    Route::post('/clinics/{clinic}/charge', [ClinicController::class, 'charge'])->name('clinics.charge');
    Route::post('/clinics/{clinic}/password', [ClinicController::class, 'password'])->name('clinics.password');
});
