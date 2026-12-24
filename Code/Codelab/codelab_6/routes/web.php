<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookWebController;

Route::get('/', function () {
    return view('welcome');
});

// Routes the browser URL (/books) to the BookWebController index method
// Catatan: nama route diberi prefix "web." agar tidak bentrok dengan
// nama "books.index" yang otomatis dibuat oleh apiResource di routes/api.php
Route::get('/books', [BookWebController::class, 'index'])->name('web.books.index');
