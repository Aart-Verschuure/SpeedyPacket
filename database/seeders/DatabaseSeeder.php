<?php

namespace Database\Seeders;

use App\Models\User;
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
            StatusSeeder::class,
            ProvinceSeeder::class,
            PriceRateSeeder::class,
            PickupPointSeeder::class,
        ]);

        // Testgebruiker (wachtwoord: password) met voorbeeldpakketten.
        if (! User::query()->where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        $this->call(DemoPackageSeeder::class);
    }
}
