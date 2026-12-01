<?php

namespace Database\Seeders;

use App\Models\distribution_center;
use App\Models\order;
use App\Models\package;
use App\Models\postcode_range;
use App\Models\price_rate;
use App\Models\status;
use App\Models\storage_location;
use App\Models\task;
use App\Models\trip;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoPackageSeeder extends Seeder
{
    /**
     * Voorbeeldpakketten in alle fases, zodat elke rol iets te doen heeft:
     * de verzender moet aanmelden, het DC moet sorteren, de koerier moet
     * bezorgen en de ontvanger kan volgen en retourneren.
     */
    public function run(): void
    {
        $receiver = User::query()->where('username', 'test')->first();
        $sender = User::query()->where('username', 'webwinkel')->first();
        $bookshop = User::query()->where('username', 'boekhandel')->first();
        $warehouse = User::query()->where('username', 'magazijn')->first();
        $coordinator = User::query()->where('username', 'coordinator')->first();
        $courier = User::query()->where('username', 'koerier')->first();

        $this->seedSanne($sender, $bookshop, $warehouse, $courier);

        if ($receiver === null || $sender === null || $bookshop === null || $courier === null || $sender->packages()->exists()) {
            return;
        }

        $center = distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail();

        $examples = [
            // [verzender, omschrijving, ontvanger-account?, naam, straat, nr, postcode, plaats, stap, dagen geleden bezorgd]
            [$sender, 'Wollen trui, maat M', true, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::ORDERED, null],
            [$sender, 'Koffiebonen 1 kg', true, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::REGISTERED, null],
            [$bookshop, 'Drie romans', true, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::SORTING_AT_DISTRIBUTION_CENTER, null],
            [$sender, 'Wintersokken (5 paar)', false, 'Jan de Vries', 'Kerkstraat', '12', '1012 AB', 'Amsterdam', status::READY_AT_DISTRIBUTION_CENTER, null],
            [$sender, 'Sjaal en muts', false, 'Fatima El Amrani', 'Oudegracht', '150', '3511 AZ', 'Utrecht', status::READY_AT_COLLECTION_POINT, null],
            [$bookshop, 'Kookboek', true, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::OUT_FOR_DELIVERY, null],
            [$sender, 'Thermoskan', false, 'Pieter Jansen', 'Lange Nieuwstraat', '7', '3512 PA', 'Utrecht', status::OUT_FOR_DELIVERY, null],
            [$sender, 'Handschoenen', true, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::DELIVERED, 2],
            [$bookshop, 'Agenda 2027', true, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::DELIVERED, 10],
            [$sender, 'Regenjas', true, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::DELIVERED, 45],
        ];

        foreach ($examples as $i => [$from, $description, $hasAccount, $name, $street, $number, $postcode, $city, $step, $deliveredDaysAgo]) {
            $this->createExample($i, $from, $hasAccount ? $receiver : null, $description, $name, $street, $number, $postcode, $city, $step, $deliveredDaysAgo, $warehouse ?? $from, $courier, $center);
        }

        // Een retour voor het pakket dat 10 dagen geleden is bezorgd.
        $agenda = package::query()->whereHas('order', fn ($q) => $q->where('description', 'Agenda 2027'))->first();
        $agenda?->retour()->create(['requested_at' => now()->subDays(1), 'cost' => $agenda->price ?? 0, 'is_paid' => true]);

        // Een afwijking: de ontvanger was niet thuis.
        $thermos = package::query()->whereHas('order', fn ($q) => $q->where('description', 'Thermoskan'))->first();
        $thermos?->deviations()->create(['reported_by' => $courier->id, 'type' => 'not_home', 'notes' => 'Kaartje in de bus gedaan.']);

        // Een taak van de coördinator voor de magazijnmedewerker.
        if ($coordinator !== null && $warehouse !== null) {
            $task = task::query()->create([
                'coordinator_id' => $coordinator->id,
                'employee_id' => $warehouse->id,
                'description' => 'Pakketten voor Noord-Holland klaarzetten voor de koerier van 14:00 uur.',
            ]);

            $socks = package::query()->whereHas('order', fn ($q) => $q->where('description', 'Wintersokken (5 paar)'))->first();

            if ($socks !== null) {
                $task->packages()->attach($socks->id);
            }
        }
    }

    /**
     * Bezorgde pakketten voor ontvanger Sanne, om retourneren te testen:
     * één binnen de retourtermijn, één precies op de grens (30 dagen) en
     * één net erbuiten (31 dagen), waarbij de knop "Retour" ontbreekt.
     */
    private function seedSanne(?User $sender, ?User $bookshop, ?User $warehouse, ?User $courier): void
    {
        $sanne = User::query()->where('username', 'sanne')->first();

        if ($sanne === null || $sender === null || $bookshop === null || $courier === null || $sanne->orders()->where('description', 'Winterjas')->exists()) {
            return;
        }

        $center = distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail();

        $examples = [
            [$sender, 'Wandelschoenen', 5],
            [$bookshop, 'Fotoboek Eindhoven', 30],
            [$sender, 'Winterjas', 31],
        ];

        foreach ($examples as $i => [$from, $description, $deliveredDaysAgo]) {
            $this->createExample($i, $from, $sanne, $description, 'Sanne Bakker', 'Marktplein', '3', '5611 EM', 'Eindhoven', status::DELIVERED, $deliveredDaysAgo, $warehouse ?? $from, $courier, $center);
        }
    }

    /**
     * Maakt één voorbeeldpakket en zet het door tot de gegeven stap.
     */
    private function createExample(int $i, User $from, ?User $receiver, string $description, string $name, string $street, string $number, string $postcode, string $city, int $step, ?int $deliveredDaysAgo, User $by, User $courier, distribution_center $center): void
    {
        $start = now()->subDays(($deliveredDaysAgo ?? 0) + 3);

        $order = order::query()->create([
            'user_id' => $receiver?->id,
            'order_date' => $start,
            'is_paid' => true,
            'receiver_name' => $name,
            'receiver_email' => $receiver->email ?? strtolower(str_replace(' ', '.', $name)).'@example.com',
            'receiver_phone' => '0687654321',
            'description' => $description,
            'delivery_street' => $street,
            'delivery_house_number' => $number,
            'delivery_city' => $city,
            'delivery_postal_code' => $postcode,
            'desired_delivery_date' => $deliveredDaysAgo ? now()->subDays($deliveredDaysAgo) : now()->addDays(2),
            'time_slot' => ['morning', 'afternoon', 'evening'][$i % 3],
            'status' => 'betaald',
        ]);

        $registered = $step >= status::REGISTERED;
        $rate = price_rate::query()->orderBy('price')->skip($i % 3)->first();

        $package = package::query()->create([
            'order_id' => $order->id,
            'sender_id' => $from->id,
            'status_id' => status::initial()->id,
            'province_id' => postcode_range::provinceFor($postcode)?->id,
            'package_number' => package::generatePackageNumber(),
            'tracking_code' => package::generateTrackingCode(),
            'weight_kg' => $registered ? 1.5 + $i : null,
            'length_cm' => $registered ? 40 : null,
            'width_cm' => $registered ? 30 : null,
            'height_cm' => $registered ? 20 : null,
            'price' => $registered ? $rate?->price : null,
            'expected_delivery_date' => $order->desired_delivery_date,
        ]);

        $package->statusLogs()->create(['status_id' => $package->status_id, 'user_id' => $from->id, 'source' => 'system']);

        if ($step > status::ORDERED) {
            $package->advanceTo($step, $by, 'system');
        }

        // Pakketten in het DC krijgen een plek in het rek.
        if ($step >= status::SORTING_AT_DISTRIBUTION_CENTER && $step <= status::READY_AT_COLLECTION_POINT && $step !== status::TO_COLLECTION_POINT) {
            $package->forceFill(['storage_id' => storage_location::assign($package, $center)->id])->save();
        }

        // Pakketten onderweg naar de klant zitten in de rit van de koerier.
        if ($step >= status::OUT_FOR_DELIVERY) {
            $package->forceFill(['trip_id' => trip::today($courier, $package->province_id)->id])->save();
        }

        if ($deliveredDaysAgo !== null) {
            $package->forceFill([
                'delivered_at' => now()->subDays($deliveredDaysAgo),
                'delivered_to' => 'receiver',
            ])->save();
        }

        // Tijdstippen van de statusgeschiedenis spreiden over de afgelopen dagen.
        foreach ($package->statusLogs()->orderBy('id')->get() as $n => $log) {
            $log->forceFill(['created_at' => $start->copy()->addHours($n * 4), 'updated_at' => $start->copy()->addHours($n * 4)])->save();
        }
    }
}
