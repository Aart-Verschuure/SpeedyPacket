<?php

namespace Tests\Feature;

use App\Models\distribution_center;
use App\Models\package;
use App\Models\province;
use App\Models\status;
use App\Models\storage_location;
use App\Models\task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesPackages;
use Tests\TestCase;

/**
 * Het distributiecentrum: scannen, automatisch sorteren, uitschrijven en taken.
 */
class DistributionCenterTest extends TestCase
{
    use CreatesPackages, RefreshDatabase;

    private User $sender;

    private User $warehouse;

    private User $coordinator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedReferenceData();
        $center = distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail();

        $this->sender = User::factory()->sender()->create();
        $this->warehouse = User::factory()->warehouse()->create(['distribution_center_id' => $center->id]);
        $this->coordinator = User::factory()->coordinator()->create(['distribution_center_id' => $center->id]);
    }

    public function test_scanning_on_arrival_sorts_the_package_automatically(): void
    {
        $package = $this->makePackage($this->sender, null, status::TO_DISTRIBUTION_CENTER, [
            'delivery_postal_code' => '4331 AJ',
            'delivery_city' => 'Middelburg',
        ]);

        $this->actingAs($this->warehouse)
            ->post(route('dc.scan.store'), ['code' => $package->qrPayload()])
            ->assertRedirect(route('dc.packages.show', $package));

        $package->refresh();
        $this->assertSame(status::SORTING_AT_DISTRIBUTION_CENTER, $package->step());
        $this->assertNotNull($package->storage_id);
        $this->assertStringStartsWith('Zeeland – ', $package->locationLabel());
        $this->assertStringContainsString('rek ', $package->locationLabel());
        $this->assertStringContainsString('plank 1', $package->locationLabel());
        $this->assertStringEndsWith('pakket '.$package->package_number, $package->locationLabel());
    }

    public function test_a_code_can_be_typed_in_by_hand(): void
    {
        $package = $this->makePackage($this->sender, null, status::TO_DISTRIBUTION_CENTER);

        $this->actingAs($this->warehouse)
            ->post(route('dc.scan.store'), ['code' => ' '.strtolower($package->tracking_code).' '])
            ->assertRedirect(route('dc.packages.show', $package));
    }

    public function test_an_unknown_code_gives_an_error(): void
    {
        $this->actingAs($this->warehouse)
            ->post(route('dc.scan.store'), ['code' => 'SP000000000000'])
            ->assertSessionHasErrors('code');
    }

    public function test_a_full_shelf_moves_on_to_the_next_shelf(): void
    {
        $center = distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail();
        $first = null;

        for ($i = 0; $i <= storage_location::SHELF_CAPACITY; $i++) {
            $package = $this->makePackage($this->sender);
            $location = storage_location::assign($package, $center);
            $package->forceFill(['storage_id' => $location->id])->save();
            $first ??= $location;
        }

        $this->assertSame(1, $first->shelf);
        $this->assertSame(2, $location->shelf);
        $this->assertSame($first->rack, $location->rack);
    }

    public function test_the_employee_moves_the_package_on_with_one_button(): void
    {
        $package = $this->makePackage($this->sender, null, status::TO_DISTRIBUTION_CENTER);
        $this->actingAs($this->warehouse)->post(route('dc.scan.store'), ['code' => $package->tracking_code]);

        $this->actingAs($this->warehouse)->post(route('dc.packages.advance', $package))->assertRedirect();

        $this->assertSame(status::READY_AT_DISTRIBUTION_CENTER, $package->refresh()->step());

        // Klaargezet: nu kan alleen uitschrijven aan een koerier, niet nog een knop.
        $this->actingAs($this->warehouse)->post(route('dc.packages.advance', $package))->assertSessionHasErrors('status');
    }

    public function test_the_warehouse_employee_checks_packages_out_to_a_courier(): void
    {
        $courier = User::factory()->courier()->create(['distribution_center_id' => $this->warehouse->distribution_center_id]);
        $package = $this->makePackage($this->sender, null, status::READY_AT_DISTRIBUTION_CENTER);

        $this->actingAs($this->warehouse)
            ->post(route('dc.packages.checkout', $package), ['courier_id' => $courier->id])
            ->assertRedirect();

        $package->refresh()->load('trip');
        $this->assertSame(status::TO_COLLECTION_POINT, $package->step());
        $this->assertNull($package->storage_id);
        $this->assertSame($courier->id, $package->trip->courier_id);
    }

    public function test_a_package_for_another_province_stays_visible_after_check_out(): void
    {
        $courier = User::factory()->courier()->create(['distribution_center_id' => $this->warehouse->distribution_center_id]);
        $package = $this->makePackage($this->sender, null, status::TO_DISTRIBUTION_CENTER, [
            'delivery_postal_code' => '4331 AJ',
            'delivery_city' => 'Middelburg',
        ]);

        $this->actingAs($this->warehouse)->post(route('dc.scan.store'), ['code' => $package->tracking_code]);
        $this->actingAs($this->warehouse)->post(route('dc.packages.advance', $package));

        $this->actingAs($this->warehouse)
            ->post(route('dc.packages.checkout', $package), ['courier_id' => $courier->id])
            ->assertRedirect(route('dc.packages.show', $package));

        // Het pakket ligt niet meer in het rek, maar hoort nog bij dit centrum.
        $this->actingAs($this->warehouse)->get(route('dc.packages.show', $package))->assertOk();
        $this->actingAs($this->warehouse)
            ->get(route('dc.centers.show', ['center' => $this->warehouse->distribution_center_id, 'filter' => 'koerier']))
            ->assertInertia(fn (Assert $page) => $page->where('packages.data.0.id', $package->id));
    }

    public function test_a_package_given_to_a_courier_of_another_center_stays_visible(): void
    {
        // Pakket voor Zeeland, meegegeven aan een koerier van DC Middelburg: na het
        // uitschrijven hoort het via rek, provincie of koerier niet meer bij Utrecht.
        $courier = User::factory()->courier()->create(['distribution_center_id' => $this->center('Zeeland')->id]);
        $package = $this->makePackage($this->sender, null, status::TO_DISTRIBUTION_CENTER, [
            'delivery_postal_code' => '4331 AJ',
            'delivery_city' => 'Middelburg',
        ]);

        $this->actingAs($this->warehouse)->post(route('dc.scan.store'), ['code' => $package->tracking_code]);
        $this->actingAs($this->warehouse)->post(route('dc.packages.advance', $package));

        $this->actingAs($this->warehouse)
            ->post(route('dc.packages.checkout', $package), ['courier_id' => $courier->id])
            ->assertRedirect(route('dc.packages.show', $package));

        $this->actingAs($this->warehouse)->get(route('dc.packages.show', $package))->assertOk();
        $this->actingAs($this->warehouse)
            ->get(route('dc.centers.show', ['center' => $this->warehouse->distribution_center_id, 'filter' => 'koerier']))
            ->assertInertia(fn (Assert $page) => $page->where('packages.data.0.id', $package->id));
    }

    public function test_only_the_warehouse_employee_may_check_out(): void
    {
        $courier = User::factory()->courier()->create();
        $package = $this->makePackage($this->sender, null, status::READY_AT_DISTRIBUTION_CENTER);

        $this->actingAs($this->coordinator)
            ->post(route('dc.packages.checkout', $package), ['courier_id' => $courier->id])
            ->assertForbidden();
    }

    public function test_a_package_can_be_given_to_a_courier_of_any_distribution_center(): void
    {
        $other = User::factory()->courier()->create(['distribution_center_id' => $this->center('Zeeland')->id]);
        $own = User::factory()->courier()->create(['distribution_center_id' => $this->warehouse->distribution_center_id]);
        $package = $this->makePackage($this->sender, null, status::READY_AT_DISTRIBUTION_CENTER);

        // In de keuzelijst staan alle koeriers, met hun centrum erbij.
        $this->actingAs($this->warehouse)
            ->get(route('dc.packages.show', $package))
            ->assertInertia(fn (Assert $page) => $page
                ->has('couriers', 2)
                ->where('couriers', fn ($couriers) => collect($couriers)->pluck('id')->sort()->values()->all() === collect([$own->id, $other->id])->sort()->values()->all()
                    && collect($couriers)->firstWhere('id', $other->id)['center'] === 'DC Middelburg'));

        $this->actingAs($this->warehouse)
            ->post(route('dc.packages.checkout', $package), ['courier_id' => $other->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($other->id, $package->refresh()->trip->courier_id);

        // Iemand die geen koerier is, kan niet gekozen worden.
        $notACourier = User::factory()->receiver()->create();
        $next = $this->makePackage($this->sender, null, status::READY_AT_DISTRIBUTION_CENTER);

        $this->actingAs($this->warehouse)
            ->post(route('dc.packages.checkout', $next), ['courier_id' => $notACourier->id])
            ->assertSessionHasErrors('courier_id');
    }

    public function test_the_warehouse_employee_is_sent_to_the_page_of_his_own_center(): void
    {
        $this->actingAs($this->warehouse)
            ->get(route('dc.index'))
            ->assertRedirect(route('dc.centers.show', $this->warehouse->distribution_center_id));

        // Zonder distributiecentrum: een duidelijke melding.
        $loose = User::factory()->warehouse()->create();
        $this->actingAs($loose)->get(route('dc.index'))->assertForbidden();
    }

    public function test_the_warehouse_employee_only_sees_the_packages_of_his_own_center(): void
    {
        $own = $this->makePackage($this->sender, null, status::READY_AT_DISTRIBUTION_CENTER);
        $foreign = $this->makePackage($this->sender, null, status::READY_AT_DISTRIBUTION_CENTER, [
            'delivery_postal_code' => '4331 AJ',
            'delivery_city' => 'Middelburg',
        ]);
        $zeeland = $this->center('Zeeland');

        $this->actingAs($this->warehouse)
            ->get(route('dc.centers.show', $this->warehouse->distribution_center_id))
            ->assertInertia(fn (Assert $page) => $page
                ->where('center.name', 'DC Utrecht')
                ->has('centers', 0)
                ->has('packages.data', 1)
                ->where('packages.data.0.id', $own->id));

        // Niet de pagina van een ander centrum, en niet een pakket van een ander centrum.
        $this->actingAs($this->warehouse)->get(route('dc.centers.show', $zeeland))->assertForbidden();
        $this->actingAs($this->warehouse)->get(route('dc.packages.show', $foreign))->assertForbidden();

        // Scannen geeft een melding in plaats van het pakket te openen.
        $this->actingAs($this->warehouse)
            ->post(route('dc.scan.store'), ['code' => $foreign->tracking_code])
            ->assertRedirect(route('dc.index'));
    }

    public function test_a_package_scanned_on_arrival_belongs_to_the_center_that_scanned_it(): void
    {
        // Een pakket voor Zeeland komt binnen in Utrecht: daar ligt het nu in het rek.
        $package = $this->makePackage($this->sender, null, status::TO_DISTRIBUTION_CENTER, [
            'delivery_postal_code' => '4331 AJ',
            'delivery_city' => 'Middelburg',
        ]);

        $this->actingAs($this->warehouse)
            ->post(route('dc.scan.store'), ['code' => $package->tracking_code])
            ->assertRedirect(route('dc.packages.show', $package));

        $this->actingAs($this->warehouse)
            ->get(route('dc.centers.show', $this->warehouse->distribution_center_id))
            ->assertInertia(fn (Assert $page) => $page->has('packages.data', 1));
    }

    public function test_the_coordinator_can_switch_between_centers(): void
    {
        $foreign = $this->makePackage($this->sender, null, status::READY_AT_DISTRIBUTION_CENTER, [
            'delivery_postal_code' => '4331 AJ',
            'delivery_city' => 'Middelburg',
        ]);
        $zeeland = $this->center('Zeeland');

        $this->actingAs($this->coordinator)
            ->get(route('dc.centers.show', $zeeland))
            ->assertInertia(fn (Assert $page) => $page
                ->where('center.name', 'DC Middelburg')
                ->has('centers', distribution_center::query()->count())
                ->has('packages.data', 1)
                ->where('packages.data.0.id', $foreign->id));

        $this->actingAs($this->coordinator)->get(route('dc.packages.show', $foreign))->assertOk();
    }

    public function test_the_coordinator_sees_how_many_employees_each_center_has(): void
    {
        $zeeland = $this->center('Zeeland');
        User::factory()->courier()->count(2)->create(['distribution_center_id' => $zeeland->id]);
        User::factory()->warehouse()->create(['distribution_center_id' => $zeeland->id]);

        $this->actingAs($this->coordinator)
            ->get(route('dc.staff.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('dc/staff')
                ->has('centers', distribution_center::query()->count())
                ->where('centers', fn ($centers) => collect($centers)->firstWhere('name', 'DC Middelburg')['couriers'] !== null
                    && count(collect($centers)->firstWhere('name', 'DC Middelburg')['couriers']) === 2
                    && count(collect($centers)->firstWhere('name', 'DC Middelburg')['warehouse']) === 1
                    && count(collect($centers)->firstWhere('name', 'DC Utrecht')['warehouse']) === 1));
    }

    public function test_only_the_coordinator_can_see_the_employee_overview_and_nobody_can_change_it(): void
    {
        $this->actingAs($this->warehouse)->get(route('dc.staff.index'))->assertForbidden();
        $this->actingAs(User::factory()->courier()->create())->get(route('dc.staff.index'))->assertForbidden();

        // Het overzicht is alleen om te bekijken: er is geen route om iets op te slaan.
        $this->actingAs($this->coordinator)->post('/dc/medewerkers')->assertMethodNotAllowed();
        $this->actingAs($this->coordinator)->put('/dc/medewerkers')->assertMethodNotAllowed();
    }

    private function center(string $province): distribution_center
    {
        return distribution_center::query()
            ->whereHas('province', fn ($q) => $q->where('name', $province))
            ->firstOrFail();
    }

    public function test_arrival_at_the_local_collection_point_is_also_scanned(): void
    {
        $package = $this->makePackage($this->sender, null, status::TO_COLLECTION_POINT);

        $this->actingAs($this->warehouse)->post(route('dc.scan.store'), ['code' => $package->tracking_code]);

        $package->refresh();
        $this->assertSame(status::SORTING_AT_COLLECTION_POINT, $package->step());
        $this->assertNotNull($package->storage_id);
    }

    public function test_the_distribution_center_sees_all_information(): void
    {
        $receiver = User::factory()->receiver()->create(['phone_number' => '0611111111']);
        $package = $this->makePackage($this->sender, $receiver, status::SORTING_AT_DISTRIBUTION_CENTER);

        $this->actingAs($this->coordinator)
            ->get(route('dc.packages.show', $package))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dc/show')
                ->where('package.receiver.email', $receiver->email)
                ->where('package.receiver.phone', '0611111111')
                ->has('package.logs'));
    }

    public function test_other_roles_have_no_access_to_the_distribution_center(): void
    {
        foreach ([User::factory()->receiver()->create(), $this->sender, User::factory()->courier()->create()] as $user) {
            $this->actingAs($user)->get(route('dc.index'))->assertForbidden();
        }
    }

    public function test_a_returned_package_is_received_and_sent_back(): void
    {
        $package = $this->makePackage($this->sender, User::factory()->receiver()->create(), status::DELIVERED);
        $package->retour()->create(['requested_at' => now(), 'cost' => 6.95, 'is_paid' => true]);

        $this->actingAs($this->warehouse)->post(route('dc.packages.retour.receive', $package))->assertRedirect();
        $this->actingAs($this->warehouse)->post(route('dc.packages.retour.return', $package))->assertRedirect();

        $retour = $package->retour->refresh();
        $this->assertNotNull($retour->received_at);
        $this->assertNotNull($retour->returned_at);
    }

    public function test_the_coordinator_gives_tasks_to_warehouse_employees(): void
    {
        $package = $this->makePackage($this->sender);

        $this->actingAs($this->coordinator)
            ->post(route('dc.tasks.store'), [
                'employee_id' => $this->warehouse->id,
                'description' => 'Rek Zeeland opruimen',
                'tracking_codes' => $package->tracking_code,
            ])
            ->assertRedirect(route('dc.tasks.index'));

        $task = task::query()->firstOrFail();
        $this->assertSame($this->warehouse->id, $task->employee_id);
        $this->assertTrue($task->packages->contains($package));

        $this->actingAs($this->warehouse)
            ->get(route('dc.tasks.index'))
            ->assertInertia(fn (Assert $page) => $page->has('tasks', 1)->where('canCreate', false));

        $this->actingAs($this->warehouse)->post(route('dc.tasks.complete', $task))->assertRedirect();
        $this->assertNotNull($task->refresh()->completed_at);
    }

    public function test_a_warehouse_employee_cannot_create_tasks(): void
    {
        $this->actingAs($this->warehouse)
            ->post(route('dc.tasks.store'), ['employee_id' => $this->warehouse->id, 'description' => 'Iets'])
            ->assertForbidden();
    }

    public function test_tasks_with_an_unknown_tracking_code_are_refused(): void
    {
        $this->actingAs($this->coordinator)
            ->post(route('dc.tasks.store'), [
                'employee_id' => $this->warehouse->id,
                'description' => 'Iets',
                'tracking_codes' => 'SP000000000000',
            ])
            ->assertSessionHasErrors('tracking_codes');
    }

    public function test_the_distribution_center_records_a_deviation(): void
    {
        $package = $this->makePackage($this->sender);

        $this->actingAs($this->warehouse)
            ->post(route('deviations.store', $package), ['type' => 'broken', 'notes' => 'Hoek ingedeukt'])
            ->assertRedirect();

        $this->assertDatabaseHas('deviations', ['package_id' => $package->id, 'type' => 'broken', 'reported_by' => $this->warehouse->id]);
    }

    public function test_two_centers_serve_all_provinces(): void
    {
        $this->assertSame(['DC Middelburg', 'DC Utrecht'], distribution_center::query()->orderBy('name')->pluck('name')->all());

        // Elke provincie hoort bij een van de twee centra.
        $this->assertSame(0, province::query()->whereNull('distribution_center_id')->count());
        $this->assertCount(8, distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail()->provinces);

        // Een pakket voor Gouda (Zuid-Holland) hoort bij DC Middelburg, niet bij DC Utrecht.
        $middelburg = $this->center('Zeeland');
        $utrecht = distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail();
        $package = $this->makePackage($this->sender, null, status::REGISTERED, [
            'delivery_city' => 'Gouda',
            'delivery_postal_code' => '2801 AB',
        ]);

        $this->assertSame('Limburg, Noord-Brabant, Zeeland en Zuid-Holland', $middelburg->provinceNames());
        $this->assertTrue($middelburg->hasPackage($package));
        $this->assertFalse($utrecht->hasPackage($package));
        $this->assertSame($middelburg->id, distribution_center::forPackage($package)?->id);
        $this->assertTrue(package::query()->inDistributionCenter($middelburg)->whereKey($package->id)->exists());
        $this->assertFalse(package::query()->inDistributionCenter($utrecht)->whereKey($package->id)->exists());
    }
}
