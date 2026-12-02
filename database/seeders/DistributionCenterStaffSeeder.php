<?php

namespace Database\Seeders;

use App\Models\distribution_center;
use App\Models\role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Minstens één magazijnmedewerker per centrum, plus een paar koeriers. Een
 * koerier is bij elk centrum te kiezen, dus niet elk centrum heeft er een.
 * Maakt alleen aan wat ontbreekt, dus opnieuw draaien kan gewoon.
 * Login bijv. "magazijn-middelburg" / "password".
 */
class DistributionCenterStaffSeeder extends Seeder
{
    /**
     * Bij deze centra hoort een koerier (naast Kees Koerier uit DemoUserSeeder).
     */
    private const COURIER_CITIES = ['Groningen', 'Zwolle', 'Utrecht', 'Eindhoven'];

    public function run(): void
    {
        foreach (distribution_center::query()->orderBy('name')->get() as $center) {
            if ($center->staffCount(role::WAREHOUSE) === 0) {
                $this->createStaff($center, role::WAREHOUSE, 'magazijn', 'Magazijn');
            }

            $hasCourier = User::query()->where('username', 'koerier-'.Str::slug($center->city))->exists();

            if (in_array($center->city, self::COURIER_CITIES, true) && ! $hasCourier) {
                $this->createStaff($center, role::COURIER, 'koerier', 'Koerier');
            }
        }
    }

    private function createStaff(distribution_center $center, string $roleName, string $prefix, string $label): void
    {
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
