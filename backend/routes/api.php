<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('doctors', [BookingController::class, 'doctors']);
Route::get('slots', [BookingController::class, 'slots']);
Route::post('appointments', [BookingController::class, 'store'])->middleware('throttle:30,1');
Route::get('my-appointments/{code}', [BookingController::class, 'show'])->middleware('throttle:30,1');
Route::post('my-appointments/{code}/cancel', [BookingController::class, 'cancel'])->middleware('throttle:30,1');
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', EnsureRole::class . ':admin,reception'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    Route::get('appointments', [AdminController::class, 'appointments']);
    Route::patch('appointments/{appointment}/status', [AdminController::class, 'updateStatus']);
    Route::get('dashboard/today', [AdminController::class, 'today']);
    Route::get('working-hours', [AdminController::class, 'workingHours']);

    Route::middleware(EnsureRole::class . ':admin')->group(function () {
        Route::post('working-hours', [AdminController::class, 'saveWorkingHours']);
        Route::delete('working-hours/{workingHour}', [AdminController::class, 'deleteWorkingHour']);
    });
});
