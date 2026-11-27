<?php

namespace Database\Seeders;

use App\Models\status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    /**
     * Vult de tabel met alle statussen die een pakket kan hebben.
     */
    public function run(): void
    {
        $statuses = [
            ['Besteld', '#64748b'],
            ['Aangemeld', '#3753a2'],
            ['Inpakken', '#3753a2'],
            ['Sorteren bij verzender', '#3753a2'],
            ['Onderweg naar distributiecentrum', '#d97706'],
            ['Aangekomen in distributiecentrum', '#0e7490'],
            ['Aangemeld in distributiecentrum', '#0e7490'],
            ['Sorteren in distributiecentrum', '#0e7490'],
            ['Klaargezet in distributiecentrum', '#0e7490'],
            ['Onderweg naar verzamelpunt', '#d97706'],
            ['Aangekomen bij verzamelpunt', '#7c3aed'],
            ['Sorteren bij verzamelpunt', '#7c3aed'],
            ['Klaargezet bij verzamelpunt', '#7c3aed'],
            ['Onderweg naar ontvanger', '#ea580c'],
            ['Bezorgd', '#16a34a'],
        ];

        foreach ($statuses as $i => [$name, $color]) {
            status::query()->updateOrCreate(
                ['name' => $name],
                ['phase' => status::PHASES[$i], 'color' => $color],
            );
        }
    }
}
