<?php

namespace Database\Seeders;

use App\Models\order;
use App\Models\package;
use App\Models\postcode_range;
use App\Models\status;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoPackageSeeder extends Seeder
{
    /**
     * Maakt een paar voorbeeldpakketten in verschillende fases voor de
     * testgebruiker, zodat je track & trace en retouren kunt uitproberen.
     */
    public function run(): void
    {
        $user = User::query()->where('email', 'test@example.com')->first();

        if ($user === null || $user->packages()->exists()) {
            return;
        }

        $examples = [
            // [ontvanger, straat, huisnummer, postcode, plaats, stap, bezorgd]
            ['Jan de Vries', 'Kerkstraat', '12', '1012 AB', 'Amsterdam', 0, false],
            ['Fatima El Amrani', 'Stationsweg', '4', '3511 CE', 'Utrecht', 7, false],
            ['Pieter Jansen', 'Dorpsstraat', '88', '9711 LM', 'Groningen', 13, false],
            ['Sanne Bakker', 'Marktplein', '3', '5611 EM', 'Eindhoven', 14, true],
        ];

        foreach ($examples as [$receiver, $street, $number, $postcode, $city, $step, $delivered]) {
            $order = order::query()->create([
                'user_id' => $user->id,
                'order_date' => now()->subDays(3),
                'is_paid' => true,
                'receiver_name' => $receiver,
                'delivery_street' => $street,
                'delivery_house_number' => $number,
                'delivery_city' => $city,
                'delivery_postal_code' => $postcode,
                'desired_delivery_date' => now()->addDay(),
                'time_slot' => 'afternoon',
                'status' => 'betaald',
            ]);

            $currentStatus = status::query()->where('phase', status::PHASES[$step])->firstOrFail();

            $package = package::query()->create([
                'order_id' => $order->id,
                'sender_id' => $user->id,
                'status_id' => $currentStatus->id,
                'province_id' => postcode_range::provinceFor($postcode)?->id,
                'package_number' => package::generatePackageNumber(),
                'tracking_code' => package::generateTrackingCode(),
                'weight_kg' => 3.5,
                'length_cm' => 40,
                'width_cm' => 30,
                'height_cm' => 20,
                'price' => 6.95,
                'expected_delivery_date' => now()->addDay(),
            ]);

            // Statusgeschiedenis opbouwen: een log per doorlopen stap.
            for ($i = 0; $i <= $step; $i++) {
                $log = $package->statusLogs()->create([
                    'status_id' => status::query()->where('phase', status::PHASES[$i])->value('id'),
                    'user_id' => $user->id,
                    'source' => 'system',
                ]);
                $log->created_at = now()->subDays(3)->addHours($i * 4);
                $log->save();
            }

            if ($delivered) {
                $package->forceFill([
                    'delivered_at' => now()->subHours(2),
                    'delivered_to' => 'receiver',
                ])->save();
            }
        }
    }
}
