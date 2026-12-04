<?php

namespace Tests\Feature;

use App\Models\distribution_center;
use App\Models\package;
use App\Models\status;
use App\Models\trip;
use App\Models\User;
use App\Services\TrafficService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesPackages;
use Tests\TestCase;

/**
 * De koerier: lijst met te bezorgen pakketten, verkeersinformatie,
 * scannen bij aflevering en afwijkingen melden.
 */
class CourierTest extends TestCase
{
    use CreatesPackages, RefreshDatabase;

    private User $courier;

    private User $sender;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedReferenceData();
        $this->courier = User::factory()->courier()->create();
        $this->sender = User::factory()->sender()->create();

        // Ophaalpunten worden echt opgezocht; in de test zonder internet.
        Http::fake([
            'api.pdok.nl/*' => Http::response(['response' => ['docs' => []]]),
            'overpass-api.de/*' => Http::response(['elements' => []]),
        ]);
    }

    private function packageOnTrip(?User $courier = null): package
    {
        $package = $this->makePackage($this->sender, User::factory()->receiver()->create(), status::OUT_FOR_DELIVERY);
        $package->forceFill(['trip_id' => trip::today($courier ?? $this->courier, $package->province_id)->id])->save();

        return $package;
    }

    public function test_the_courier_sees_only_his_own_packages(): void
    {
        $own = $this->packageOnTrip();
        $this->packageOnTrip(User::factory()->courier()->create());

        $this->actingAs($this->courier)
            ->get(route('courier.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('courier/index')
                ->has('toDeliver', 1)
                ->where('toDeliver.0.id', $own->id));
    }

    public function test_traffic_is_on_its_own_page_and_not_on_the_trip(): void
    {
        config(['services.traffic.url' => 'https://verkeer.test/actueel_beeld.xml.gz']);
        Http::fake(['verkeer.test/*' => Http::response($this->ndwFile())]);

        $this->actingAs($this->courier)
            ->get(route('courier.index'))
            ->assertInertia(fn (Assert $page) => $page->missing('traffic'));

        $this->actingAs($this->courier)
            ->get(route('courier.traffic'))
            ->assertInertia(fn (Assert $page) => $page->component('courier/traffic')->has('traffic'));

        // Alleen voor koeriers.
        $this->actingAs(User::factory()->sender()->create())->get(route('courier.traffic'))->assertForbidden();
    }

    public function test_the_courier_cannot_open_someone_elses_package(): void
    {
        $other = $this->packageOnTrip(User::factory()->courier()->create());

        $this->actingAs($this->courier)->get(route('courier.packages.show', $other))->assertForbidden();
        $this->actingAs($this->courier)
            ->post(route('courier.scan.store'), ['code' => $other->tracking_code])
            ->assertSessionHasErrors('code');
    }

    public function test_scanning_the_qr_code_opens_the_delivery(): void
    {
        $package = $this->packageOnTrip();

        $this->actingAs($this->courier)
            ->post(route('courier.scan.store'), ['code' => $package->qrPayload()])
            ->assertRedirect(route('courier.packages.show', ['package' => $package, 'gescand' => 1]));
    }

    public function test_the_courier_delivers_a_package(): void
    {
        $package = $this->packageOnTrip();

        $this->actingAs($this->courier)
            ->post(route('courier.packages.deliver', $package), ['delivered_to' => 'receiver'])
            ->assertRedirect(route('courier.index'));

        $package->refresh();
        $this->assertSame(status::DELIVERED, $package->step());
        $this->assertNotNull($package->delivered_at);
        $this->assertSame('receiver', $package->delivered_to);
    }

    public function test_when_nobody_is_home_the_courier_chooses_neighbors_or_a_pickup_point(): void
    {
        $package = $this->packageOnTrip();

        $this->actingAs($this->courier)
            ->post(route('courier.packages.deliver', $package), ['delivered_to' => 'neighbor'])
            ->assertSessionHasErrors('delivered_note');

        $this->actingAs($this->courier)
            ->post(route('courier.packages.deliver', $package), ['delivered_to' => 'neighbor', 'delivered_note' => 'Huisnummer 6'])
            ->assertRedirect();

        $this->assertSame('Huisnummer 6', $package->refresh()->delivered_note);
    }

    public function test_the_courier_cannot_edit_package_information(): void
    {
        $package = $this->packageOnTrip();

        $this->actingAs($this->courier)->get(route('packages.edit', $package))->assertForbidden();
        $this->actingAs($this->courier)->post(route('dc.packages.advance', $package))->assertForbidden();
        $this->actingAs($this->courier)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_the_courier_records_a_deviation(): void
    {
        $package = $this->packageOnTrip();

        $this->actingAs($this->courier)
            ->post(route('deviations.store', $package), ['type' => 'not_home'])
            ->assertRedirect();

        $this->assertDatabaseHas('deviations', ['package_id' => $package->id, 'type' => 'not_home']);

        // Niet voor pakketten van een andere koerier.
        $other = $this->packageOnTrip(User::factory()->courier()->create());
        $this->actingAs($this->courier)->post(route('deviations.store', $other), ['type' => 'not_home'])->assertForbidden();
    }

    /**
     * Een klein verkeersbestand in hetzelfde formaat (DATEX II) als dat van het NDW.
     */
    private function ndwFile(): string
    {
        $record = fn (string $type, string $inner, float $lat, float $lon, string $validity = '<com:overallStartTime>2020-01-01T00:00:00Z</com:overallStartTime>') => <<<XML
            <sit:situation id="{$type}{$lat}"><sit:situationRecord xsi:type="sit:{$type}" id="r{$type}{$lat}" version="1">
              <sit:validity><com:validityStatus>definedByValidityTimeSpec</com:validityStatus>
                <com:validityTimeSpecification>{$validity}</com:validityTimeSpecification></sit:validity>
              {$inner}
              <sit:locationReference xsi:type="loc:PointLocation"><loc:pointByCoordinates><loc:pointCoordinates>
                <loc:latitude>{$lat}</loc:latitude><loc:longitude>{$lon}</loc:longitude>
              </loc:pointCoordinates></loc:pointByCoordinates></sit:locationReference>
            </sit:situationRecord></sit:situation>
            XML;

        $records = implode('', [
            // Utrecht: een file van 4,1 km met 10 minuten vertraging.
            $record('AbnormalTraffic', '<sit:impact><sit:delays><sit:delayTimeValue>600.0</sit:delayTimeValue></sit:delays></sit:impact><sit:abnormalTrafficType>stationaryTraffic</sit:abnormalTrafficType><sit:queueLength>4100</sit:queueLength>', 52.07, 5.06),
            // Utrecht: een afgesloten rijbaan tot eind 2099.
            $record('RoadOrCarriagewayOrLaneManagement', '<sit:cause><sit:causeType>roadMaintenance</sit:causeType></sit:cause><sit:roadOrCarriagewayOrLaneManagementType>carriagewayClosures</sit:roadOrCarriagewayOrLaneManagementType>', 52.10, 5.10, '<com:overallStartTime>2020-01-01T00:00:00Z</com:overallStartTime><com:overallEndTime>2099-12-31T17:00:00Z</com:overallEndTime>'),
            // Utrecht, maar al voorbij: niet tonen.
            $record('Accident', '<sit:accidentType>other</sit:accidentType>', 52.08, 5.08, '<com:overallStartTime>2020-01-01T00:00:00Z</com:overallStartTime><com:overallEndTime>2020-01-02T00:00:00Z</com:overallEndTime>'),
            // Utrecht, maar een snelheidsbeperking: niet nodig voor de koerier.
            $record('SpeedManagement', '<sit:speedManagementType>speedRestrictionInOperation</sit:speedManagementType>', 52.09, 5.09),
            // Friesland: valt buiten het rayon.
            $record('RoadOrCarriagewayOrLaneManagement', '<sit:roadOrCarriagewayOrLaneManagementType>laneClosures</sit:roadOrCarriagewayOrLaneManagementType>', 53.10, 5.80),
        ]);

        $xml = <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <mc:messageContainer xmlns:sit="http://datex2.eu/schema/3/situation" xmlns:mc="http://datex2.eu/schema/3/messageContainer" xmlns:loc="http://datex2.eu/schema/3/locationReferencing" xmlns:com="http://datex2.eu/schema/3/common">
              <mc:payload xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:type="sit:SituationPublication" lang="nl">{$records}</mc:payload>
            </mc:messageContainer>
            XML;

        // Het NDW levert het bestand ingepakt aan.
        return (string) gzencode(trim($xml));
    }

    public function test_traffic_information_for_the_courier_area_is_shown(): void
    {
        config(['services.traffic.url' => 'https://verkeer.test/actueel_beeld.xml.gz']);
        Http::fake(['verkeer.test/*' => Http::response($this->ndwFile())]);

        $this->packageOnTrip();

        $this->actingAs($this->courier)
            ->get(route('courier.traffic'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('courier/traffic')
                ->where('traffic.0.province', 'Utrecht')
                // De kaart zoomt in op het rayon.
                ->where('traffic.0.bounds', [51.95, 52.31, 4.79, 5.64])
                ->where('traffic.0.available', true)
                ->where('traffic.0.total', 2)
                // De file eerst, dan de afsluiting; niet het oude ongeval, de
                // snelheidsbeperking of de afsluiting in Friesland.
                ->has('traffic.0.items', 2)
                ->where('traffic.0.items.0.type', 'File')
                ->where('traffic.0.items.0.description', 'Stilstaand verkeer')
                ->where('traffic.0.items.0.delay_minutes', 10)
                ->where('traffic.0.items.0.length_km', 4.1)
                ->where('traffic.0.items.1.type', 'Afsluiting')
                ->where('traffic.0.items.1.until', '2099-12-31T17:00:00+00:00'));
    }

    public function test_traffic_is_shown_for_the_area_of_the_distribution_center_and_of_the_packages(): void
    {
        config(['services.traffic.url' => 'https://verkeer.test/actueel_beeld.xml.gz']);
        Http::fake(['verkeer.test/*' => Http::response($this->ndwFile())]);

        $middelburg = distribution_center::whereHas('province', fn ($q) => $q->where('name', 'Zeeland'))->firstOrFail();
        $this->courier->forceFill(['distribution_center_id' => $middelburg->id])->save();

        // Zonder pakketten: alleen het eigen rayon. DC Middelburg bedient het zuiden en westen.
        $this->actingAs($this->courier)
            ->get(route('courier.traffic'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('traffic', 4)
                ->where('traffic.0.province', 'Limburg')
                ->where('traffic.1.province', 'Noord-Brabant')
                ->where('traffic.2.province', 'Zeeland')
                ->where('traffic.3.province', 'Zuid-Holland'));

        // Met een pakket voor Utrecht: eerst het eigen rayon, daarna Utrecht.
        $this->packageOnTrip();

        $this->actingAs($this->courier)
            ->get(route('courier.traffic'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('traffic', 5)
                ->where('traffic.0.province', 'Limburg')
                ->where('traffic.3.province', 'Zuid-Holland')
                ->where('traffic.4.province', 'Utrecht'));
    }

    public function test_when_the_traffic_data_is_unavailable_the_page_still_works(): void
    {
        config(['services.traffic.url' => 'https://verkeer.test/actueel_beeld.xml.gz']);
        Http::fakeSequence('verkeer.test/*')
            ->push('Service Unavailable', 503)
            ->push('<html>geen xml</html>')
            ->push($this->ndwFile());

        $this->assertFalse(app(TrafficService::class)->incidentsFor('Utrecht')['available']);
        $this->actingAs($this->courier)->get(route('courier.traffic'))->assertOk();

        // Een fout wordt niet bewaard: de volgende keer proberen we het opnieuw.
        $this->assertTrue(app(TrafficService::class)->incidentsFor('Utrecht')['available']);
    }
}
