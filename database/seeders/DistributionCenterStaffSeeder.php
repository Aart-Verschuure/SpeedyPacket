<?php

namespace Database\Seeders;

use App\Models\distribution_center;
use App\Models\role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Zorgt dat elk distributiecentrum minimaal één magazijnmedewerker en één
 * koerier heeft. Alleen wat ontbreekt wordt aangemaakt; bestaande accounts
 * blijven zoals ze zijn. Je kunt deze seeder dus veilig opnieuw draaien:
 *
 *   php artisan db:seed --class=DistributionCenterStaffSeeder
 *
 * Inloggen met bijvoorbeeld "magazijn-middelburg" of "koerier-middelburg",
 * wachtwoord "password".
 */
class DistributionCenterStaffSeeder extends Seeder
{
    /**
     * Rol => [begin van de gebruikersnaam, voornaam].
     */
    private const STAFF = [
        role::WAREHOUSE => ['magazijn', 'Magazijn'],
        role::COURIER => ['koerier', 'Koerier'],
    ];

    public function run(): void
    {
        foreach (distribution_center::query()->orderBy('name')->get() as $center) {
            foreach (self::STAFF as $roleName => [$prefix, $label]) {
                if ($center->staffCount($roleName) > 0) {
                    continue;
                }

                $slug = Str::slug($center->city);

                User::query()->forceCreate([
                    'username' => "{$prefix}-{$slug}",
                    'name' => "{$label} {$center->city}",
                    'email' => "{$prefix}.{$slug}@example.com",
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                    'street' => $center->street,
                    'house_number' => $center->house_number,
                    'postalcode' => $center->postal_code,
                    'city' => $center->city,
                    'phone_number' => '0612345678',
                    'role_id' => role::named($roleName)->id,
                    'distribution_center_id' => $center->id,
                ]);
            }
        }
    }
}
