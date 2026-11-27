<?php

namespace Database\Seeders;

use App\Models\pickup_point;
use App\Models\postcode_range;
use Illuminate\Database\Seeder;

class PickupPointSeeder extends Seeder
{
    /**
     * Vult een aantal (verzonnen) ophaalpunten verspreid over Nederland.
     */
    public function run(): void
    {
        $weekdays = 'Ma t/m za 09:00 – 18:00';
        $long = 'Ma t/m za 08:00 – 21:00, zo 12:00 – 18:00';

        $points = [
            // [naam, straat, huisnummer, postcode, plaats, openingstijden]
            ['Boekhandel Het Pakhuis', 'Damstraat', '21', '1012 JM', 'Amsterdam', $weekdays],
            ['Supermarkt De Buurt', 'Javastraat', '88', '1094 HJ', 'Amsterdam', $long],
            ['Tabakszaak De Hoek', 'Grote Houtstraat', '45', '2011 SE', 'Haarlem', $weekdays],
            ['Kantoorboekhandel Almere', 'Stadhuisplein', '7', '1315 HR', 'Almere', $weekdays],
            ['Drogisterij Lelystad', 'Stationsplein', '3', '8232 BS', 'Lelystad', $weekdays],
            ['Fietsenmaker Leiden', 'Breestraat', '102', '2311 CS', 'Leiden', $weekdays],
            ['Supermarkt Rotterdam-Centrum', 'Witte de Withstraat', '60', '3012 BR', 'Rotterdam', $long],
            ['Cadeauwinkel Den Haag', 'Spuistraat', '18', '2511 BD', 'Den Haag', $weekdays],
            ['Boekhandel Domstad', 'Oudegracht', '150', '3511 AZ', 'Utrecht', $weekdays],
            ['Supermarkt Amersfoort', 'Langestraat', '33', '3811 AA', 'Amersfoort', $long],
            ['Drogisterij Arnhem', 'Ketelstraat', '12', '6811 EM', 'Arnhem', $weekdays],
            ['Kantoorboekhandel Nijmegen', 'Broerstraat', '40', '6511 KM', 'Nijmegen', $weekdays],
            ['Tabakszaak Middelburg', 'Lange Delft', '55', '4331 AJ', 'Middelburg', $weekdays],
            ['Supermarkt Eindhoven', 'Stratumseind', '9', '5611 EN', 'Eindhoven', $long],
            ['Boekhandel Den Bosch', 'Hinthamerstraat', '77', '5211 MG', 's-Hertogenbosch', $weekdays],
            ['Drogisterij Maastricht', 'Grote Staat', '28', '6211 CV', 'Maastricht', $weekdays],
            ['Supermarkt Venlo', 'Lomstraat', '14', '5911 EH', 'Venlo', $long],
            ['Fietsenmaker Zwolle', 'Diezerstraat', '66', '8011 RJ', 'Zwolle', $weekdays],
            ['Kantoorboekhandel Enschede', 'Oude Markt', '5', '7511 GA', 'Enschede', $weekdays],
            ['Tabakszaak Assen', 'Kruisstraat', '11', '9401 AC', 'Assen', $weekdays],
            ['Supermarkt Emmen', 'Hoofdstraat', '90', '7811 EP', 'Emmen', $long],
            ['Boekhandel Leeuwarden', 'Nieuwestad', '120', '8911 CX', 'Leeuwarden', $weekdays],
            ['Drogisterij Groningen', 'Herestraat', '44', '9711 LJ', 'Groningen', $weekdays],
            ['Supermarkt Delfzijl', 'Waterstraat', '8', '9934 AW', 'Delfzijl', $long],
        ];

        foreach ($points as [$name, $street, $number, $postcode, $city, $hours]) {
            $province = postcode_range::provinceFor($postcode);

            if ($province === null) {
                continue;
            }

            pickup_point::query()->updateOrCreate(
                ['name' => $name],
                [
                    'province_id' => $province->id,
                    'street' => $street,
                    'house_number' => $number,
                    'postal_code' => $postcode,
                    'city' => $city,
                    'opening_hours' => $hours,
                ],
            );
        }
    }
}
