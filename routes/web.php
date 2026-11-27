<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PickupPointController;
use App\Http\Controllers\RetourController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Zendingen van de klant: overzicht, versturen, bekijken, wijzigen en annuleren.
    Route::resource('zendingen', PackageController::class)
        ->parameters(['zendingen' => 'package'])
        ->names('packages');

    Route::post('zendingen/{package}/retour', [RetourController::class, 'store'])->name('packages.retour');
    Route::get('retour', [RetourController::class, 'index'])->name('retours.index');

    Route::get('ophaalpunten', [PickupPointController::class, 'index'])->name('pickup-points.index');
});

Route::middleware(['auth'])->group(function () {
    // Maximaal 10 zoekopdrachten per minuut, zodat postcodes niet te raden zijn.
    Route::get('volgen', TrackingController::class)
        ->middleware('throttle:10,1')
        ->name('volgen');
});

require __DIR__.'/settings.php';
