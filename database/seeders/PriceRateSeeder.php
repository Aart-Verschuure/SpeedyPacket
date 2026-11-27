<?php

namespace Database\Seeders;

use App\Models\price_rate;
use Illuminate\Database\Seeder;

class PriceRateSeeder extends Seeder
{
    /**
     * Vult de tarieven. Dezelfde bedragen staan op de homepagina.
     */
    public function run(): void
    {
        $rates = [
            // [max gewicht in kg, max langste zijde in cm, prijs]
            [2, 38, 4.25],
            [5, 60, 6.95],
            [10, 100, 9.50],
            [23, 175, 14.95],
        ];

        foreach ($rates as [$weight, $size, $price]) {
            price_rate::query()->updateOrCreate(
                ['max_weight_kg' => $weight, 'max_size_cm' => $size],
                ['price' => $price],
            );
        }
    }
}
