<?php

use App\Http\Controllers\Api\EventController as ApiEventController;
use App\Http\Controllers\Api\RegistrationController as ApiRegistrationController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index'])->name('events.index');

// Vue 3 explorer page (Lab 6): Blade only mounts the app and hands over config.
Route::get('/explorer', [EventController::class, 'explorer'])->name('explorer');

// JSON API for the Vue client. It sits under the web middleware group so the
// session cookie and CSRF protection apply to the POST.
Route::prefix('api')->name('api.')->group(function (): void {
    Route::get('/events', [ApiEventController::class, 'index'])->name('events.index');
    Route::get('/events/{event}', [ApiEventController::class, 'show'])
        ->whereNumber('event')
        ->name('events.show');
    Route::post('/registrations', [ApiRegistrationController::class, 'store'])
        ->name('registrations.store');
});

// JSON endpoint used by resources/js/modules/availability.js
Route::get('/events/{event}/availability', [EventController::class, 'availability'])
    ->whereNumber('event')
    ->name('events.availability');

Route::resource('events', EventController::class)->except(['index']);

Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');

Route::get('/registrations/success', [RegistrationController::class, 'success'])
    ->name('registrations.success');
