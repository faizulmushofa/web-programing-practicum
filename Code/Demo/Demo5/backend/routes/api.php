<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CreatorContentController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserMediaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTE — bisa diakses tanpa login
|--------------------------------------------------------------------------
| - Autentikasi (register, login)
| - Katalog media: hanya baca (index, show) agar penonton bisa melihat
*/
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::get('media', [MediaController::class, 'index']);
Route::get('media/{media}', [MediaController::class, 'show'])->name('media.show');


Route::middleware('auth:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });

    Route::get('users/{user}/media', [UserMediaController::class, 'index']);
    Route::post('users/{user}/media/{media}', [UserMediaController::class, 'attach']);
    Route::delete('users/{user}/media/{media}', [UserMediaController::class, 'detach']);
});

Route::middleware(['auth:api', 'role:admin'])->group(function () {
    Route::post('media', [MediaController::class, 'store']);
    Route::put('media/{media}', [MediaController::class, 'update']);
    Route::patch('media/{media}', [MediaController::class, 'update']);
    Route::delete('media/{media}', [MediaController::class, 'destroy']);

    Route::apiResource('users', UserController::class);
    Route::apiResource('roles', RoleController::class)->only(['index', 'show']);
});


Route::middleware(['auth:api', 'role:creator,admin'])
    ->prefix('creator')
    ->name('creator.')
    ->group(function () {
        Route::apiResource('contents', CreatorContentController::class);
    });
