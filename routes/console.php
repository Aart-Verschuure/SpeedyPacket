<?php

use App\Models\api_key;
use App\Models\pickup_point;
use App\Services\PickupPointService;
use App\Services\TrafficService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ophaalpunten:importeren {provincie? : Alleen deze provincie, bijvoorbeeld Utrecht}', function (PickupPointService $service, ?string $provincie = null) {
    $areas = TrafficService::PROVINCE_BOUNDS;

    if ($provincie !== null) {
        $areas = array_filter($areas, fn (string $name) => strcasecmp($name, $provincie) === 0, ARRAY_FILTER_USE_KEY);

        if ($areas === []) {
            $this->error("Onbekende provincie: {$provincie}");

            return 1;
        }
    }

    $failed = 0;

    foreach ($areas as $name => [$minLat, $maxLat, $minLon, $maxLon]) {
        $count = $service->importArea($minLat, $maxLat, $minLon, $maxLon);

        if ($count === null) {
            $this->warn("{$name}: geen Overpass-server bereikbaar, later opnieuw proberen.");
            $failed++;

            continue;
        }

        $this->info("{$name}: {$count} ophaalpunten opgeslagen.");
    }

    $this->line('Totaal in de database: '.pickup_point::query()->count());

    return $failed === 0 ? 0 : 1;
})->purpose('Haal echte ophaalpunten uit OpenStreetMap op');

// De ophaalpunten veranderen niet vaak: één keer per week bijwerken is genoeg.
Schedule::command('ophaalpunten:importeren')->weeklyOn(1, '03:00');

Artisan::command('facturatie:sleutel {naam : Voor welk systeem de sleutel is}', function (string $naam) {
    [, $plain] = api_key::generate($naam);

    $this->info('Nieuwe API-sleutel voor "'.$naam.'":');
    $this->line($plain);
    $this->warn('Bewaar deze sleutel goed: hij wordt maar één keer getoond.');
})->purpose('Maak een sleutel aan voor de facturatie-API');

Artisan::command('facturatie:intrekken {naam}', function (string $naam) {
    $count = api_key::query()->where('name', $naam)->whereNull('revoked_at')->update(['revoked_at' => now()]);

    $this->info("{$count} sleutel(s) ingetrokken.");
})->purpose('Trek de API-sleutels van een systeem in');
