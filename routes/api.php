<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\LibraryController;
use Illuminate\Support\Facades\Route;

// Session, cookies a CSRF zabezpečuje skupina `api` (pozri bootstrap/app.php).
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
});

Route::middleware('auth')->group(function () {
    Route::get('libraries', [LibraryController::class, 'index']);
    Route::post('libraries', [LibraryController::class, 'store']);

    Route::get('catalog/search', [CatalogController::class, 'search']);
});
