<?php

use App\Http\Controllers\Api\AdController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthController::class, 'api'])->name('api.health');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('api.login');

Route::get('/ads/active', [AdController::class, 'active'])->name('ads.active');

Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword'])
    ->middleware('throttle:forgot-password')
    ->name('api.password.forgot');

Route::post('/verify-otp', [PasswordResetController::class, 'verifyOtp'])
    ->middleware('throttle:verify-otp')
    ->name('api.password.verify-otp');

Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
    ->middleware('throttle:reset-password')
    ->name('api.password.reset');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', UserController::class);

    Route::get('/users', [UserController::class, 'index'])
        ->middleware('can:users.view')
        ->name('users.index');
    Route::post('/users', [UserController::class, 'store'])
        ->middleware('can:users.create')
        ->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])
        ->middleware('can:users.view')
        ->name('users.show');
    Route::match(['put', 'patch'], '/users/{user}', [UserController::class, 'update'])
        ->middleware('can:users.update')
        ->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->middleware('can:users.delete')
        ->name('users.destroy');

    Route::get('/ads', [AdController::class, 'index'])
        ->middleware('can:ads.view')
        ->name('ads.index');
    Route::post('/ads', [AdController::class, 'store'])
        ->middleware('can:ads.create')
        ->name('ads.store');
    Route::get('/ads/{ad}', [AdController::class, 'show'])
        ->middleware('can:ads.view')
        ->name('ads.show');
    Route::match(['put', 'patch'], '/ads/{ad}', [AdController::class, 'update'])
        ->middleware('can:ads.update')
        ->name('ads.update');
    Route::delete('/ads/{ad}', [AdController::class, 'destroy'])
        ->middleware('can:ads.delete')
        ->name('ads.destroy');

    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware('can:roles.view')
        ->name('roles.index');
    Route::get('/roles/{role}', [RoleController::class, 'show'])
        ->middleware('can:roles.view')
        ->name('roles.show');
    Route::get('/permissions', [PermissionController::class, 'index'])
        ->middleware('can:permissions.view')
        ->name('permissions.index');
});
