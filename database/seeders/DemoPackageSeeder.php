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
     * Voorbeeldpakketten in alle fases, zodat elke rol iets te doen heeft.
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
        $this->seedBothCenters($sender, $bookshop, $receiver);

        // Niet kijken of de webwinkel al pakketten heeft: die van Sanne hierboven tellen dan ook mee.
        $alreadySeeded = order::query()->where('description', 'Wollen trui, maat M')->exists();

        if ($receiver === null || $sender === null || $bookshop === null || $courier === null || $alreadySeeded) {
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
     * Retour testen met Sanne: bezorgd binnen de termijn, op precies 30 dagen
     * en op 31 dagen (dan is er geen retourknop).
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
     * Pakketten verspreid over beide centra en alle fases, zodat magazijn en
     * koerier in Utrecht én Middelburg iets te doen hebben.
     */
    private function seedBothCenters(?User $sender, ?User $bookshop, ?User $receiver): void
    {
        $users = User::query()->whereIn('username', ['magazijn', 'magazijn2', 'koerier', 'gerrit', 'sanne'])->get()->keyBy('username');
        $utrecht = distribution_center::query()->where('name', 'DC Utrecht')->first();
        $middelburg = distribution_center::query()->where('name', 'DC Middelburg')->first();

        if ($sender === null || $bookshop === null || $utrecht === null || $middelburg === null || $users->count() < 5) {
            return;
        }

        // Per centrum: het centrum, de magazijnmedewerker en de koerier.
        $north = [$utrecht, $users['magazijn'], $users['koerier']];
        $south = [$middelburg, $users['magazijn2'], $users['gerrit']];

        // Elke set heeft zijn eigen controle, zodat een latere set ook in een bestaande database komt.
        $this->seedCourierRounds($sender, $bookshop, $receiver, $north, $south);

        if (order::query()->where('description', 'Bureaulamp')->exists()) {
            return;
        }

        $examples = [
            // [centrum, verzender, omschrijving, ontvanger-account, naam, straat, nr, postcode, plaats, stap, dagen geleden bezorgd]
            [$north, $sender, 'Bureaulamp', null, 'Jan Bakker', 'Prinsengracht', '263', '1017 CT', 'Amsterdam', status::ORDERED, null],
            [$north, $bookshop, 'Fietstas', null, 'Lisa de Boer', 'Biltstraat', '88', '3581 KP', 'Utrecht', status::TO_DISTRIBUTION_CENTER, null],
            [$north, $sender, 'Puzzel 1000 stukjes', $receiver, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::REGISTERED_AT_DISTRIBUTION_CENTER, null],
            [$north, $sender, 'Sportschoenen, maat 43', null, 'Ahmed Yilmaz', 'Langestraat', '15', '3811 AA', 'Amersfoort', status::READY_AT_DISTRIBUTION_CENTER, null],
            [$north, $bookshop, 'Bordspel', null, 'Emma Visser', 'Grote Markt', '9', '8011 CW', 'Zwolle', status::READY_AT_COLLECTION_POINT, null],
            [$north, $sender, 'Koptelefoon', $receiver, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::OUT_FOR_DELIVERY, null],
            [$south, $sender, 'Plantenpot', null, 'Sophie Mulder', 'Coolsingel', '40', '3011 AD', 'Rotterdam', status::REGISTERED, null],
            [$south, $bookshop, 'Laptoptas', null, 'Daan Smit', 'Lange Voorhout', '34', '2511 BT', 'Den Haag', status::TO_DISTRIBUTION_CENTER, null],
            [$south, $sender, 'Theepot', null, 'Noor Hendriks', 'Markt', '1', '4331 AJ', 'Middelburg', status::SORTING_AT_DISTRIBUTION_CENTER, null],
            [$south, $sender, 'Speelgoedauto', $users['sanne'], 'Sanne Bakker', 'Marktplein', '3', '5611 EM', 'Eindhoven', status::READY_AT_DISTRIBUTION_CENTER, null],
            [$south, $bookshop, 'Fietslampjes', null, 'Lucas Peters', 'Grote Markt', '20', '4811 AA', 'Breda', status::READY_AT_COLLECTION_POINT, null],
            [$south, $sender, 'Dekbed 140x200', null, 'Eva Jacobs', 'Vrijthof', '5', '6211 CN', 'Maastricht', status::OUT_FOR_DELIVERY, null],
            [$south, $sender, 'Wandelsokken', null, 'Tim de Wit', 'Markt', '30', '2801 AB', 'Gouda', status::DELIVERED, 3],
        ];

        foreach ($examples as $i => [[$center, $warehouse, $courier], $from, $description, $account, $name, $street, $number, $postcode, $city, $step, $deliveredDaysAgo]) {
            $this->createExample($i, $from, $account, $description, $name, $street, $number, $postcode, $city, $step, $deliveredDaysAgo, $warehouse, $courier, $center);
        }

    }

    /**
     * Elke koerier een volle rit (twee pakketten naar de klant, één naar het
     * verzamelpunt) en elk centrum nog drie pakketten in het rek.
     *
     * @param  array{distribution_center, User, User}  $north
     * @param  array{distribution_center, User, User}  $south
     */
    private function seedCourierRounds(User $sender, User $bookshop, ?User $receiver, array $north, array $south): void
    {
        if (order::query()->where('description', 'Bureaustoel')->exists()) {
            return;
        }

        $examples = [
            // Kees (Utrecht)
            [$north, $sender, 'Bureaustoel', null, 'Bram Kuipers', 'Haarlemmerstraat', '45', '1015 BS', 'Amsterdam', status::OUT_FOR_DELIVERY],
            [$north, $bookshop, 'Woordenboek Nederlands', null, 'Iris van Dam', 'Rijnkade', '8', '6811 AA', 'Arnhem', status::OUT_FOR_DELIVERY],
            [$north, $sender, 'Wollen deken', null, 'Joris Postma', 'Vismarkt', '12', '9711 AA', 'Groningen', status::TO_COLLECTION_POINT],
            // Gerrit (Middelburg)
            [$south, $sender, 'Keukenweegschaal', null, 'Yara Bos', 'Witte de Withstraat', '20', '3012 AA', 'Rotterdam', status::OUT_FOR_DELIVERY],
            [$south, $bookshop, 'Stripboeken (set van 4)', null, 'Milan Claes', 'Heuvel', '3', '5038 AA', 'Tilburg', status::OUT_FOR_DELIVERY],
            [$south, $sender, 'Regenlaarzen', null, 'Femke Willems', 'Parade', '7', '5911 AA', 'Venlo', status::TO_COLLECTION_POINT],
            // In het rek van DC Utrecht
            [$north, $sender, 'Fotolijstjes', null, 'Sjoerd Dijkstra', 'Nieuwestad', '22', '8911 AA', 'Leeuwarden', status::SORTING_AT_DISTRIBUTION_CENTER],
            [$north, $bookshop, 'Atlas van Nederland', null, 'Anouk Vermeer', 'Grote Houtstraat', '60', '2011 AA', 'Haarlem', status::READY_AT_DISTRIBUTION_CENTER],
            [$north, $sender, 'Badjas', $receiver, 'Test User', 'Stationsweg', '4', '3511 CE', 'Utrecht', status::READY_AT_COLLECTION_POINT],
            // In het rek van DC Middelburg
            [$south, $sender, 'Strandlaken', null, 'Kim de Smet', 'Boulevard de Ruyter', '15', '4381 AA', 'Vlissingen', status::SORTING_AT_DISTRIBUTION_CENTER],
            [$south, $bookshop, 'Delfts blauw bord', null, 'Ruben Hoek', 'Oude Delft', '90', '2611 AA', 'Delft', status::READY_AT_DISTRIBUTION_CENTER],
            [$south, $sender, 'Bluetooth-speaker', null, 'Lotte Maas', 'Stratumseind', '11', '5611 AA', 'Eindhoven', status::READY_AT_COLLECTION_POINT],
        ];

        foreach ($examples as $i => [[$center, $warehouse, $courier], $from, $description, $account, $name, $street, $number, $postcode, $city, $step]) {
            $this->createExample($i, $from, $account, $description, $name, $street, $number, $postcode, $city, $step, null, $warehouse, $courier, $center);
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

        // Pakketten onderweg (naar het verzamelpunt of de klant) zitten in de rit van de koerier.
        if ($step === status::TO_COLLECTION_POINT || $step >= status::OUT_FOR_DELIVERY) {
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
