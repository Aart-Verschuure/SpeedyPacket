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
     * Testaccount per rol, wachtwoord "password". 2FA stel je in bij de eerste
     * login (zie ook App\Support\RoleTwoFactor).
     */
    public function run(): void
    {
        $dcUtrecht = distribution_center::query()->where('name', 'DC Utrecht')->first();
        $dcMiddelburg = distribution_center::query()->where('name', 'DC Middelburg')->first();

        $users = [
            // [gebruikersnaam, naam, e-mail, rol, straat, nr, postcode, plaats, distributiecentrum]
            ['test', 'Test User', 'test@example.com', role::RECEIVER, 'Stationsweg', '4', '3511 CE', 'Utrecht', null],
            ['sanne', 'Sanne Bakker', 'sanne@example.com', role::RECEIVER, 'Marktplein', '3', '5611 EM', 'Eindhoven', null],
            ['webwinkel', 'De Groene Webwinkel', 'webwinkel@example.com', role::SENDER, 'Goudse Poort', '18', '2803 PS', 'Gouda', null],
            ['boekhandel', 'Boekhandel Het Pakhuis', 'boekhandel@example.com', role::SENDER, 'Damstraat', '21', '1012 JM', 'Amsterdam', null],
            ['coordinator', 'Carla Coördinator', 'coordinator@example.com', role::COORDINATOR, 'Lage Weide', '27', '3542 AB', 'Utrecht', $dcUtrecht],
            ['magazijn', 'Mehmet Magazijn', 'magazijn@example.com', role::WAREHOUSE, 'Lage Weide', '27', '3542 AB', 'Utrecht', $dcUtrecht],
            ['magazijn2', 'Mila Magazijn', 'magazijn2@example.com', role::WAREHOUSE, 'Arnestein', '12', '4338 PA', 'Middelburg', $dcMiddelburg],
            ['koerier', 'Kees Koerier', 'koerier@example.com', role::COURIER, 'Lage Weide', '27', '3542 AB', 'Utrecht', $dcUtrecht],
            ['gerrit', 'Gerrit Geluk', 'gerrit@example.com', role::COURIER, 'Arnestein', '12', '4338 PA', 'Middelburg', $dcMiddelburg],
            ['beheerder', 'Bart Beheerder', 'beheerder@example.com', role::ADMIN, 'Goudse Poort', '5', '2803 PS', 'Gouda', null],
        ];

        foreach ($users as [$username, $name, $email, $roleName, $street, $number, $postcode, $city, $center]) {
            // Op gebruikersnaam of e-mail, zodat een bestaand account niet dubbel wordt aangemaakt.
            $user = User::query()->where('username', $username)->orWhere('email', $email)->first()
                ?? (new User)->forceFill(['email' => $email]);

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
