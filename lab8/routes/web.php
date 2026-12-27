<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index'])->name('events.index');

// Vue 3 explorer page (Lab 6): Blade only mounts the app and hands over config.
Route::get('/explorer', [EventController::class, 'explorer'])->name('explorer');

// Session login / logout pages (Lab 7).
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// JSON endpoint used by resources/js/modules/availability.js (Lab 5), public.
Route::get('/events/{event}/availability', [EventController::class, 'availability'])
    ->whereNumber('event')
    ->name('events.availability');

// Organiser management + student registration require a session (Lab 7).
Route::middleware('auth')->group(function (): void {
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])
        ->whereNumber('event')
        ->name('events.edit');
    Route::match(['put', 'patch'], '/events/{event}', [EventController::class, 'update'])
        ->whereNumber('event')
        ->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])
        ->whereNumber('event')
        ->name('events.destroy');

    Route::post('/registrations', [RegistrationController::class, 'store'])->name('registrations.store');
    Route::get('/registrations/success', [RegistrationController::class, 'success'])->name('registrations.success');
});

// Public detail page (must come after the more specific authenticated routes).
Route::get('/events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');
