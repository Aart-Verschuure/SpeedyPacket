<?php

namespace Tests\Concerns;

use App\Models\order;
use App\Models\package;
use App\Models\postcode_range;
use App\Models\status;
use App\Models\User;
use Database\Seeders\DistributionCenterSeeder;
use Database\Seeders\PickupPointSeeder;
use Database\Seeders\PriceRateSeeder;
use Database\Seeders\ProvinceSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;

/**
 * Hulpfuncties om in tests snel een pakket in een bepaalde fase te maken.
 */
trait CreatesPackages
{
    protected function seedReferenceData(): void
    {
        $this->seed([
            RoleSeeder::class,
            StatusSeeder::class,
            ProvinceSeeder::class,
            DistributionCenterSeeder::class,
            PriceRateSeeder::class,
            PickupPointSeeder::class,
        ]);
    }

    /**
     * Maakt een pakket van $sender voor $receiver (of voor iemand zonder
     * account) en zet het door tot $step.
     *
     * @param  array<string, mixed>  $orderOverrides
     */
    protected function makePackage(User $sender, ?User $receiver = null, int $step = status::REGISTERED, array $orderOverrides = []): package
    {
        $order = order::query()->create([
            'user_id' => $receiver?->id,
            'order_date' => now(),
            'is_paid' => true,
            'receiver_name' => $receiver->name ?? 'Jan de Vries',
            'receiver_email' => $receiver->email ?? 'jan@example.com',
            'description' => 'Boek',
            'delivery_street' => 'Stationsweg',
            'delivery_house_number' => '4',
            'delivery_city' => 'Utrecht',
            'delivery_postal_code' => '3511 CE',
            'desired_delivery_date' => now()->addDays(2),
            'time_slot' => 'afternoon',
            'status' => 'betaald',
            ...$orderOverrides,
        ]);

        $registered = $step >= status::REGISTERED;

        $package = package::query()->create([
            'order_id' => $order->id,
            'sender_id' => $sender->id,
            'status_id' => status::initial()->id,
            'province_id' => postcode_range::provinceFor($order->delivery_postal_code)->id,
            'package_number' => package::generatePackageNumber(),
            'tracking_code' => package::generateTrackingCode(),
            'weight_kg' => $registered ? 3.5 : null,
            'length_cm' => $registered ? 40 : null,
            'width_cm' => $registered ? 30 : null,
            'height_cm' => $registered ? 20 : null,
            'price' => $registered ? 6.95 : null,
            'expected_delivery_date' => $order->desired_delivery_date,
        ]);

        $package->statusLogs()->create(['status_id' => $package->status_id, 'user_id' => $sender->id, 'source' => 'system']);

        if ($step > status::ORDERED) {
            $package->advanceTo($step, $sender, 'system');
        }

        return $package->refresh();
    }
}
