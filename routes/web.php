<?php

use App\Http\Controllers\CourierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviationController;
use App\Http\Controllers\DistributionCenterController;
use App\Http\Controllers\DistributionCenterStaffController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PickupPointController;
use App\Http\Controllers\PriceRateController;
use App\Http\Controllers\RetourController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UserController;
use App\Models\role;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Zonder inloggen is er geen informatie te zien. Tweestapsverificatie is
// verplicht: wie die nog niet heeft ingesteld, moet dat eerst doen.
Route::middleware(['auth', 'verified', 'two-factor'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Maximaal 10 zoekopdrachten per minuut, zodat postcodes niet te raden zijn.
    Route::get('volgen', TrackingController::class)
        ->middleware('throttle:10,1')
        ->name('volgen');

    Route::get('tarieven', [PriceRateController::class, 'index'])->name('rates.index');
    Route::get('ophaalpunten', [PickupPointController::class, 'index'])->name('pickup-points.index');

    // De retourbon (PDF) is er voor de ontvanger en voor de verzender (die hem in het pakket stopt).
    Route::get('retour/{package}/retourbon', [RetourController::class, 'slip'])->name('retours.slip');

    // Afwijkingen melden: koerier en distributiecentrum (gecontroleerd in de policy).
    Route::post('pakketten/{package}/afwijking', [DeviationController::class, 'store'])->name('deviations.store');

    // Ontvanger: bestellen, volgen, adres en bezorgdatum wijzigen, retour.
    Route::middleware('role:'.role::RECEIVER)->group(function () {
        Route::resource('bestellingen', OrderController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
            ->parameters(['bestellingen' => 'package'])
            ->names('orders');

        Route::get('retour', [RetourController::class, 'index'])->name('retours.index');
        Route::post('bestellingen/{package}/retour', [RetourController::class, 'store'])->name('retours.store');
        Route::post('bestellingen/{package}/retour/betalen', [RetourController::class, 'pay'])->name('retours.pay');
    });

    // Verzender: pakketten aanmelden, verzendlabels printen, status bekijken.
    Route::middleware('role:'.role::SENDER)->group(function () {
        Route::resource('zendingen', PackageController::class)
            ->parameters(['zendingen' => 'package'])
            ->names('packages');

        Route::get('zendingen/{package}/aanmelden', [PackageController::class, 'createRegistration'])->name('packages.registration.create');
        Route::post('zendingen/{package}/aanmelden', [PackageController::class, 'storeRegistration'])->name('packages.registration.store');
        Route::post('zendingen/{package}/status', [PackageController::class, 'advance'])->name('packages.advance');
        Route::get('zendingen/{package}/label', [PackageController::class, 'label'])->name('packages.label');
        Route::get('zendingen/{package}/pakbon', [PackageController::class, 'packingSlip'])->name('packages.packing-slip');
    });

    // Distributiecentrum: coördinator en magazijnmedewerker.
    Route::middleware('role:'.implode(',', role::DISTRIBUTION_CENTER))->prefix('dc')->name('dc.')->group(function () {
        Route::get('/', [DistributionCenterController::class, 'index'])->name('index');
        Route::get('centrum/{center}', [DistributionCenterController::class, 'center'])->name('centers.show');
        Route::get('scannen', [DistributionCenterController::class, 'scanner'])->name('scan');
        Route::post('scannen', [DistributionCenterController::class, 'scan'])->name('scan.store');

        Route::get('pakketten/{package}', [DistributionCenterController::class, 'show'])->name('packages.show');
        Route::post('pakketten/{package}/status', [DistributionCenterController::class, 'advance'])->name('packages.advance');
        Route::post('pakketten/{package}/uitschrijven', [DistributionCenterController::class, 'checkout'])->name('packages.checkout');
        Route::post('pakketten/{package}/retour-ontvangen', [DistributionCenterController::class, 'receiveRetour'])->name('packages.retour.receive');
        Route::post('pakketten/{package}/retour-terug', [DistributionCenterController::class, 'returnToSender'])->name('packages.retour.return');

        // Alleen bekijken, alleen voor de coördinator (en de beheerder).
        Route::get('medewerkers', [DistributionCenterStaffController::class, 'index'])->middleware('role:'.role::COORDINATOR)->name('staff.index');

        Route::get('taken', [TaskController::class, 'index'])->name('tasks.index');
        Route::post('taken', [TaskController::class, 'store'])->middleware('role:'.role::COORDINATOR)->name('tasks.store');
        Route::post('taken/{task}/afronden', [TaskController::class, 'complete'])->name('tasks.complete');
    });

    // Koerier: responsive webapp voor op de telefoon.
    Route::middleware('role:'.role::COURIER)->prefix('koerier')->name('courier.')->group(function () {
        Route::get('/', [CourierController::class, 'index'])->name('index');
        Route::get('verkeer', [CourierController::class, 'traffic'])->name('traffic');
        Route::get('scannen', [CourierController::class, 'scanner'])->name('scan');
        Route::post('scannen', [CourierController::class, 'scan'])->name('scan.store');
        Route::get('pakketten/{package}', [CourierController::class, 'show'])->name('packages.show');
        Route::post('pakketten/{package}/afleveren', [CourierController::class, 'deliver'])->name('packages.deliver');
    });

    // Systeembeheerder: accounts beheren.
    Route::middleware('role:'.role::ADMIN)->prefix('beheer')->name('admin.')->group(function () {
        Route::get('gebruikers', [UserController::class, 'index'])->name('users.index');
        Route::get('gebruikers/{user}/bewerken', [UserController::class, 'edit'])->name('users.edit');
        Route::put('gebruikers/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('gebruikers/{user}/deactiveren', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('gebruikers/{user}/activeren', [UserController::class, 'activate'])->name('users.activate');
        Route::post('gebruikers/{user}/2fa-resetten', [UserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
    });
});

require __DIR__.'/settings.php';
