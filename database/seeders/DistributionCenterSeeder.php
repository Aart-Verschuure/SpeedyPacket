<?php

namespace Database\Seeders;

use App\Models\distribution_center;
use App\Models\province;
use Illuminate\Database\Seeder;

class DistributionCenterSeeder extends Seeder
{
    /**
     * Twee distributiecentra (verzonnen adressen). Elk centrum ligt in de eerste
     * provincie van zijn lijst en verwerkt de pakketten voor alle provincies in
     * die lijst: Utrecht het noorden en oosten, Middelburg het zuiden en westen.
     */
    public function run(): void
    {
        $centers = [
            // plaats => [straat, huisnummer, postcode, [eigen provincie, overige provincies...]]
            'Utrecht' => ['Lage Weide', '27', '3542 AB', ['Utrecht', 'Noord-Holland', 'Flevoland', 'Gelderland', 'Overijssel', 'Drenthe', 'Groningen', 'Friesland']],
            'Middelburg' => ['Arnestein', '12', '4338 PA', ['Zeeland', 'Zuid-Holland', 'Noord-Brabant', 'Limburg']],
        ];

        foreach ($centers as $city => [$street, $number, $postcode, $provinceNames]) {
            $provinces = province::query()->whereIn('name', $provinceNames)->get()->keyBy('name');
            $home = $provinces->get($provinceNames[0]);

            if ($home === null) {
                continue;
            }

            $center = distribution_center::query()->updateOrCreate(
                ['name' => "DC {$city}"],
                [
                    'province_id' => $home->id,
                    'street' => $street,
                    'house_number' => $number,
                    'postal_code' => $postcode,
                    'city' => $city,
                ],
            );

            province::query()->whereKey($provinces->pluck('id'))->update(['distribution_center_id' => $center->id]);
        }
    }
}
