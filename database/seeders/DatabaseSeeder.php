<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Vaste gegevens die de applicatie nodig heeft.
        $this->call([
            RoleSeeder::class,
            StatusSeeder::class,
            ProvinceSeeder::class,
            DistributionCenterSeeder::class,
            PriceRateSeeder::class,
            PickupPointSeeder::class,
        ]);

        // Testdata: een account per rol (wachtwoord: password) en pakketten in alle fases.
        $this->call([
            DemoUserSeeder::class,
            // Elk distributiecentrum minimaal één magazijnmedewerker en één koerier.
            DistributionCenterStaffSeeder::class,
            DemoPackageSeeder::class,
        ]);
    }
}
