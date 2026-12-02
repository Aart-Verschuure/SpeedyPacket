<?php

namespace Database\Seeders;

use App\Models\distribution_center;
use App\Models\province;
use Illuminate\Database\Seeder;

class DistributionCenterSeeder extends Seeder
{
    /**
     * Zes distributiecentra (verzonnen adressen). Elk centrum ligt in de eerste
     * provincie en verwerkt ook de pakketten voor de tweede.
     */
    public function run(): void
    {
        $centers = [
            // plaats => [straat, huisnummer, postcode, [eigen provincie, tweede provincie]]
            'Groningen' => ['Zernikepark', '10', '9747 AN', ['Groningen', 'Friesland']],
            'Zwolle' => ['Hessenpoort', '20', '8028 PZ', ['Overijssel', 'Drenthe']],
            'Arnhem' => ['Kleefse Waard', '16', '6812 AH', ['Gelderland', 'Flevoland']],
            'Utrecht' => ['Lage Weide', '27', '3542 AB', ['Utrecht', 'Noord-Holland']],
            'Middelburg' => ['Arnestein', '12', '4338 PA', ['Zeeland', 'Zuid-Holland']],
            'Eindhoven' => ['Flight Forum', '40', '5657 DB', ['Noord-Brabant', 'Limburg']],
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
