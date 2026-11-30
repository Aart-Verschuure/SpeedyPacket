<?php

use App\Http\Controllers\Api\BillingController;
use Illuminate\Support\Facades\Route;

// Beveiligde API voor het facturatiesysteem. Maak een sleutel aan met:
//   php artisan facturatie:sleutel "Naam van het systeem"
Route::middleware(['api-key', 'throttle:60,1'])->group(function () {
    Route::get('facturatie/pakketten', BillingController::class)->name('api.billing.packages');
});
