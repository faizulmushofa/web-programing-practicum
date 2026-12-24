<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Katalog buku dapat dilihat publik; mutasi buku khusus admin
Route::apiResource('books', BookController::class)->only(['index', 'show']);
Route::apiResource('books', BookController::class)
    ->only(['store', 'update', 'destroy'])
    ->middleware(['auth:api', 'role:admin']);
// MemberController hanya punya index & show, jadi resource dibatasi
// (tanpa ini, POST/PUT/DELETE /api/members akan error 500 "undefined method")
Route::apiResource('members', MemberController::class)->only(['index', 'show']);

// authentication middleware to protect specific routes
// Catatan: nama parameter route disamakan dengan nama variabel di controller
// (Route Model Binding), sehingga {member} dan {book} - bukan {id} dan {book_id}.
Route::post('members/{member}/borrow-book', [MemberController::class, 'borrowBook'])
    ->middleware('auth:api');
Route::patch('members/{member}/return-book/{book}', [MemberController::class, 'returnBook'])
    ->middleware('auth:api');

// example group middleware (authentication middleware)
Route::group(['middleware' => 'api', 'prefix' => 'auth'], function ($router) {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:api');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth:api');
});
