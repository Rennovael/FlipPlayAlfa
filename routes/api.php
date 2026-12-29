<?php

use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Public catalog browsing stays available without a token.
Route::get('media', [MediaController::class, 'index']);
Route::get('media/{media}/cover', [MediaController::class, 'cover'])->name('media.cover');
Route::get('media/{media}', [MediaController::class, 'show']);

// Creator Studio is the only place where catalog content can be managed.
Route::prefix('creator/studio')
    ->middleware(['auth:api', 'role:creator'])
    ->group(function () {
        Route::apiResource('media', MediaController::class)
            ->parameters(['media' => 'media']);
        Route::post('media/{media}/cover', [MediaController::class, 'uploadCover']);
    });

Route::middleware('auth:api')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // Collection routes use an explicit user id for compatibility with the Modul 4 API.
    // The controller verifies that the authenticated user owns that collection.
    Route::get('users/{user}/collection', [UserCollectionController::class, 'index']);
    Route::post('users/{user}/collection/{media}', [UserCollectionController::class, 'store']);
    Route::delete('users/{user}/collection/{media}', [UserCollectionController::class, 'destroy']);
});
