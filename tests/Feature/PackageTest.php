<?php

namespace Tests\Feature;

use App\Models\package;
use App\Models\status;
use App\Models\User;
use Database\Seeders\PriceRateSeeder;
use Database\Seeders\ProvinceSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PackageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([StatusSeeder::class, ProvinceSeeder::class, PriceRateSeeder::class]);
    }

    /**
     * Geldige gegevens voor een nieuw pakket.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function packageData(array $overrides = []): array
    {
        return [
            'receiver_name' => 'Fatima El Amrani',
            'delivery_street' => 'Stationsweg',
            'delivery_house_number' => '4',
            'delivery_postal_code' => '3511ce',
            'delivery_city' => 'Utrecht',
            'desired_delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'time_slot' => 'afternoon',
            'weight_kg' => 3.5,
            'length_cm' => 40,
            'width_cm' => 30,
            'height_cm' => 20,
            ...$overrides,
        ];
    }

    private function createPackage(User $user, array $overrides = []): package
    {
        $this->actingAs($user)->post(route('packages.store'), $this->packageData($overrides));

        return package::query()->latest('id')->firstOrFail();
    }

    private function moveToStep(package $package, int $step): void
    {
        $package->update([
            'status_id' => status::query()->where('phase', status::PHASES[$step])->value('id'),
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('packages.index'))->assertRedirect(route('login'));
        $this->get(route('packages.create'))->assertRedirect(route('login'));
    }

    public function test_the_size_chosen_on_the_homepage_is_filled_in(): void
    {
        $user = User::factory()->sender()->create();

        $this->actingAs($user)
            ->get(route('packages.create', ['gewicht' => 5, 'lengte' => 60, 'breedte' => 40, 'hoogte' => 30]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('packages/create')
                ->where('prefill', [
                    'weight_kg' => '5',
                    'length_cm' => '60',
                    'width_cm' => '40',
                    'height_cm' => '30',
                ]));

        $this->actingAs($user)
            ->get(route('packages.create', ['gewicht' => 'abc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('prefill.weight_kg', ''));
    }

    public function test_a_package_can_be_sent(): void
    {
        $user = User::factory()->sender()->create();

        $response = $this->actingAs($user)->post(route('packages.store'), $this->packageData());

        $package = package::query()->with(['order', 'status', 'province'])->firstOrFail();

        $response->assertRedirect(route('packages.show', $package));
        $this->assertSame($user->id, $package->sender_id);
        $this->assertSame('6.95', $package->price);
        $this->assertSame('Utrecht', $package->province->name);
        $this->assertSame('Aangemeld', $package->status->name);
        $this->assertSame('3511 CE', $package->order->delivery_postal_code);
        $this->assertTrue($package->order->is_paid);
        $this->assertMatchesRegularExpression('/^SP\d{12}$/', $package->tracking_code);
        // Besteld en aangemeld bij verzender.
        $this->assertSame(2, $package->statusLogs()->count());
    }

    public function test_invalid_data_is_rejected(): void
    {
        $user = User::factory()->sender()->create();

        $this->actingAs($user)
            ->post(route('packages.store'), $this->packageData([
                'delivery_postal_code' => '12345',
                'desired_delivery_date' => now()->format('Y-m-d'),
                'weight_kg' => 30,
                'time_slot' => 'night',
            ]))
            ->assertSessionHasErrors(['delivery_postal_code', 'desired_delivery_date', 'weight_kg', 'time_slot']);

        $this->assertSame(0, package::query()->count());
    }

    public function test_the_overview_only_shows_own_packages(): void
    {
        $user = User::factory()->sender()->create();
        $other = User::factory()->sender()->create();
        $this->createPackage($user, ['receiver_name' => 'Mijn ontvanger']);
        $this->createPackage($other, ['receiver_name' => 'Andere ontvanger']);

        $this->actingAs($user)
            ->get(route('packages.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('packages/index')
                ->has('packages.data', 1)
                ->where('packages.data.0.receiver_name', 'Mijn ontvanger'));
    }

    public function test_the_overview_can_be_filtered_on_delivery_date_and_status(): void
    {
        $user = User::factory()->sender()->create();
        $soon = now()->addDays(2)->format('Y-m-d');
        $later = now()->addDays(5)->format('Y-m-d');

        $this->createPackage($user, ['receiver_name' => 'Snel', 'desired_delivery_date' => $soon]);
        $packing = $this->createPackage($user, ['receiver_name' => 'Later', 'desired_delivery_date' => $later]);
        $this->moveToStep($packing, status::PACKING);
        $packingId = status::forStep(status::PACKING)->id;

        // De keuzelijst heeft alle statussen, in de volgorde van de fases.
        $this->actingAs($user)
            ->get(route('packages.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('statuses', count(status::PHASES))
                ->where('statuses.0.name', 'Besteld')
                ->where('statuses.14.name', 'Bezorgd'));

        $this->actingAs($user)
            ->get(route('packages.index', ['datum' => $soon]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('packages.data', 1)
                ->where('packages.data.0.receiver_name', 'Snel')
                ->where('filters.datum', $soon));

        $this->actingAs($user)
            ->get(route('packages.index', ['status' => $packingId]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('packages.data', 1)
                ->where('packages.data.0.receiver_name', 'Later')
                ->where('filters.status', $packingId));

        // Beide filters samen, en een ongeldige datum wordt genegeerd.
        $this->actingAs($user)
            ->get(route('packages.index', ['datum' => $soon, 'status' => $packingId]))
            ->assertInertia(fn (Assert $page) => $page->has('packages.data', 0));

        $this->actingAs($user)
            ->get(route('packages.index', ['datum' => 'morgen']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('packages.data', 2)
                ->where('filters.datum', ''));
    }

    public function test_a_user_cannot_see_someone_elses_package(): void
    {
        $owner = User::factory()->sender()->create();
        $package = $this->createPackage($owner);

        $this->actingAs(User::factory()->sender()->create())
            ->get(route('packages.show', $package))
            ->assertForbidden();
    }

    public function test_a_package_can_be_changed_while_it_is_not_processed(): void
    {
        $user = User::factory()->sender()->create();
        $package = $this->createPackage($user);

        $this->actingAs($user)
            ->put(route('packages.update', $package), [
                ...$this->packageData(),
                'receiver_name' => 'Nieuwe Naam',
                'delivery_postal_code' => '9711 LM',
                'delivery_city' => 'Groningen',
            ])
            ->assertRedirect(route('packages.show', $package));

        $package->refresh()->load(['order', 'province']);
        $this->assertSame('Nieuwe Naam', $package->order->receiver_name);
        $this->assertSame('Groningen', $package->province->name);
    }

    public function test_a_processed_package_cannot_be_changed_or_cancelled(): void
    {
        $user = User::factory()->sender()->create();
        $package = $this->createPackage($user);
        $this->moveToStep($package, 5);

        $this->actingAs($user)->get(route('packages.edit', $package))->assertForbidden();
        $this->actingAs($user)->put(route('packages.update', $package), $this->packageData())->assertForbidden();
        $this->actingAs($user)->delete(route('packages.destroy', $package))->assertForbidden();
    }

    public function test_a_package_can_be_cancelled(): void
    {
        $user = User::factory()->sender()->create();
        $package = $this->createPackage($user);

        $this->actingAs($user)
            ->delete(route('packages.destroy', $package))
            ->assertRedirect(route('packages.index'));

        $this->assertSame(0, package::query()->count());
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_the_dashboard_shows_the_users_statistics(): void
    {
        $user = User::factory()->sender()->create();
        $this->createPackage($user);
        $delivered = $this->createPackage($user);
        $delivered->forceFill(['delivered_at' => now()])->save();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('stats.total', 2)
                ->where('stats.delivered', 1)
                ->where('stats.on_the_way', 1)
                ->has('recent', 2));
    }
}
