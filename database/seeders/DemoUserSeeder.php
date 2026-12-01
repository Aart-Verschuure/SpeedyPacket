<?php

namespace Database\Seeders;

use App\Models\distribution_center;
use App\Models\role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    /**
     * Een testaccount voor elke rol. Het wachtwoord is steeds "password".
     * Tweestapsverificatie is nog niet ingesteld: dat doet de gebruiker bij
     * de eerste keer inloggen (het is verplicht). Met TWO_FACTOR_PER_ROLE=true
     * deelt elke rol één 2FA (zie App\Support\RoleTwoFactor).
     */
    public function run(): void
    {
        $dcUtrecht = distribution_center::query()->where('name', 'DC Utrecht')->first();

        $users = [
            // [gebruikersnaam, naam, e-mail, rol, straat, nr, postcode, plaats, distributiecentrum]
            ['test', 'Test User', 'test@example.com', role::RECEIVER, 'Stationsweg', '4', '3511 CE', 'Utrecht', null],
            ['sanne', 'Sanne Bakker', 'sanne@example.com', role::RECEIVER, 'Marktplein', '3', '5611 EM', 'Eindhoven', null],
            ['webwinkel', 'De Groene Webwinkel', 'webwinkel@example.com', role::SENDER, 'Goudse Poort', '18', '2803 PS', 'Gouda', null],
            ['boekhandel', 'Boekhandel Het Pakhuis', 'boekhandel@example.com', role::SENDER, 'Damstraat', '21', '1012 JM', 'Amsterdam', null],
            ['coordinator', 'Carla Coördinator', 'coordinator@example.com', role::COORDINATOR, 'Lage Weide', '27', '3542 AB', 'Utrecht', $dcUtrecht],
            ['magazijn', 'Mehmet Magazijn', 'magazijn@example.com', role::WAREHOUSE, 'Lage Weide', '27', '3542 AB', 'Utrecht', $dcUtrecht],
            ['magazijn2', 'Mila Magazijn', 'magazijn2@example.com', role::WAREHOUSE, 'Lage Weide', '27', '3542 AB', 'Utrecht', $dcUtrecht],
            ['koerier', 'Kees Koerier', 'koerier@example.com', role::COURIER, 'Lage Weide', '27', '3542 AB', 'Utrecht', $dcUtrecht],
            ['beheerder', 'Bart Beheerder', 'beheerder@example.com', role::ADMIN, 'Goudse Poort', '5', '2803 PS', 'Gouda', null],
        ];

        foreach ($users as [$username, $name, $email, $roleName, $street, $number, $postcode, $city, $center]) {
            $user = User::query()->firstOrNew(['email' => $email]);

            $user->forceFill([
                'username' => $user->username ?? $username,
                'name' => $name,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'password' => $user->password ?? Hash::make('password'),
                'street' => $street,
                'house_number' => $number,
                'postalcode' => $postcode,
                'city' => $city,
                'phone_number' => '0612345678',
                'role_id' => role::named($roleName)->id,
                'distribution_center_id' => $center?->id,
            ])->save();
        }
    }
}
