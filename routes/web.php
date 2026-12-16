<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Halaman publik
Route::get('/', fn () => Inertia::render('Coins/Index'))->name('coins.index');

Route::get('/coins/{id}', fn (string $id) => Inertia::render('Coins/Show', ['coinId' => $id]))
    ->where('id', '[a-z0-9-]+')
    ->name('coins.show');

// Halaman khusus user login
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('coins.index'))->name('dashboard');
    Route::get('/watchlist', fn () => Inertia::render('Watchlist'))->name('watchlist');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';