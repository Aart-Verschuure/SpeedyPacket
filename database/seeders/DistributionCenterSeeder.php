<?php

namespace Database\Seeders;

use App\Models\distribution_center;
use App\Models\province;
use Illuminate\Database\Seeder;

class DistributionCenterSeeder extends Seeder
{
    /**
     * Een distributiecentrum per provincie (verzonnen adressen).
     */
    public function run(): void
    {
        $centers = [
            // provincie => [plaats, straat, huisnummer, postcode]
            'Groningen' => ['Groningen', 'Zernikepark', '10', '9747 AN'],
            'Friesland' => ['Leeuwarden', 'Hemrik', '45', '8912 AL'],
            'Drenthe' => ['Assen', 'Industrieweg', '8', '9403 AB'],
            'Overijssel' => ['Zwolle', 'Hessenpoort', '20', '8028 PZ'],
            'Flevoland' => ['Almere', 'Fortuneweg', '3', '1338 ZZ'],
            'Gelderland' => ['Arnhem', 'Kleefse Waard', '16', '6812 AH'],
            'Utrecht' => ['Utrecht', 'Lage Weide', '27', '3542 AB'],
            'Noord-Holland' => ['Amsterdam', 'Westpoort', '120', '1047 HL'],
            'Zuid-Holland' => ['Gouda', 'Goudse Poort', '5', '2803 PS'],
            'Zeeland' => ['Middelburg', 'Arnestein', '12', '4338 PA'],
            'Noord-Brabant' => ['Eindhoven', 'Flight Forum', '40', '5657 DB'],
            'Limburg' => ['Venlo', 'Trade Port', '9', '5928 RC'],
        ];

        foreach ($centers as $provinceName => [$city, $street, $number, $postcode]) {
            $province = province::query()->where('name', $provinceName)->first();

            if ($province === null) {
                continue;
            }

            distribution_center::query()->updateOrCreate(
                ['name' => "DC {$city}"],
                [
                    'province_id' => $province->id,
                    'street' => $street,
                    'house_number' => $number,
                    'postal_code' => $postcode,
                    'city' => $city,
                ],
            );
        }
    }
}
