<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\RegistrationController;
use Illuminate\Support\Facades\Route;



Route::middleware('web')->prefix('v1')->group(function (): void {
  
    Route::get('/events', [EventController::class, 'index'])->name('api.v1.events.index');
    Route::get('/events/{event}', [EventController::class, 'show'])
        ->whereNumber('event')
        ->name('api.v1.events.show');

   
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('api.v1.login');

    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('api.v1.me');

       
        Route::post('/events', [EventController::class, 'store'])->name('api.v1.events.store');
        Route::match(['put', 'patch'], '/events/{event}', [EventController::class, 'update'])
            ->whereNumber('event')
            ->name('api.v1.events.update');
        Route::delete('/events/{event}', [EventController::class, 'destroy'])
            ->whereNumber('event')
            ->name('api.v1.events.destroy');

        Route::get('/registrations', [RegistrationController::class, 'index'])->name('api.v1.registrations.index');
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])
            ->whereNumber('registration')
            ->name('api.v1.registrations.show');
        Route::post('/events/{event}/registrations', [RegistrationController::class, 'store'])
            ->whereNumber('event')
            ->name('api.v1.events.registrations.store');
    });
});
