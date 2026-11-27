<?php

use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('volgen', TrackingController::class)->name('volgen');
});

require __DIR__.'/settings.php';
