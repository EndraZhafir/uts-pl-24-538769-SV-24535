<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\ReadingNoteController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

/*
|--------------------------------------------------------------------------
| Protected Routes (Sanctum Token Required)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Resource CRUD Books
    Route::apiResource('books', BookController::class);

    // Feature: Reading Notes per Book
    Route::get('/books/{book}/notes', [ReadingNoteController::class, 'index']);
    Route::post('/books/{book}/notes', [ReadingNoteController::class, 'store']);
    Route::delete('/books/{book}/notes/{note}', [ReadingNoteController::class, 'destroy']);
});
