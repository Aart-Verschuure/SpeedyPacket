<?php

namespace Database\Seeders;

use App\Models\province;
use Illuminate\Database\Seeder;

class ProvinceSeeder extends Seeder
{
    /**
     * Vult de 12 provincies met hun postcodegebieden.
     *
     * Let op: de postcodegebieden zijn een vereenvoudiging. In het echt
     * lopen de provinciegrenzen niet precies gelijk met hele postcodereeksen.
     */
    public function run(): void
    {
        $provinces = [
            'Noord-Holland' => [[1000, 1299], [1380, 2158]],
            'Flevoland' => [[1300, 1379], [8200, 8259], [8300, 8329]],
            'Zuid-Holland' => [[2159, 3399], [4200, 4299]],
            'Utrecht' => [[3400, 3769], [3890, 3999]],
            'Gelderland' => [[3770, 3889], [4000, 4199], [6500, 7399]],
            'Zeeland' => [[4300, 4599]],
            'Noord-Brabant' => [[4600, 5799]],
            'Limburg' => [[5800, 6499]],
            'Overijssel' => [[7400, 7799], [8000, 8199], [8260, 8299], [8330, 8399]],
            'Drenthe' => [[7800, 7999], [9400, 9499]],
            'Friesland' => [[8400, 9299]],
            'Groningen' => [[9300, 9399], [9500, 9999]],
        ];

        foreach ($provinces as $name => $ranges) {
            $province = province::query()->firstOrCreate(['name' => $name]);

            foreach ($ranges as [$from, $to]) {
                $province->postcodeRanges()->firstOrCreate(['from' => $from, 'to' => $to]);
            }
        }
    }
}
