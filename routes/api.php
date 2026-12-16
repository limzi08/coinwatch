<?php

use App\Http\Controllers\Api\CoinController;
use App\Http\Controllers\Api\WatchlistController;
use Illuminate\Support\Facades\Route;

// Publik: siapa pun boleh melihat harga
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/coins', [CoinController::class, 'index']);
    Route::get('/coins/{id}', [CoinController::class, 'show'])->where('id', '[a-z0-9-]+');
    Route::get('/coins/{id}/chart', [CoinController::class, 'chart'])->where('id', '[a-z0-9-]+');
});

// Khusus user yang login
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/watchlist', [WatchlistController::class, 'index']);
    Route::post('/watchlist', [WatchlistController::class, 'store']);
    Route::delete('/watchlist/{coin}', [WatchlistController::class, 'destroy'])->where('coin', '[a-z0-9-]+');
});