<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\LibraryController;
use App\Http\Controllers\Api\ReadingListController;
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

    Route::get('libraries/{library}/books', [BookController::class, 'index']);
    Route::post('libraries/{library}/books', [BookController::class, 'store']);

    Route::get('books/{book}', [BookController::class, 'show']);
    Route::match(['put', 'patch'], 'books/{book}', [BookController::class, 'update']);
    Route::delete('books/{book}', [BookController::class, 'destroy']);
    Route::post('books/{book}/status', [BookController::class, 'changeStatus']);
    Route::post('books/{book}/pages', [BookController::class, 'recordPages']);

    Route::get('reading-list', [ReadingListController::class, 'index']);
    Route::post('books/{book}/priority', [ReadingListController::class, 'move']);

    Route::get('catalog/search', [CatalogController::class, 'search']);
});
