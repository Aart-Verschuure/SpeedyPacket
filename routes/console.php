<?php

use App\Models\api_key;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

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
