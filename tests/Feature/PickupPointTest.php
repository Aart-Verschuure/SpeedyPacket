<?php

namespace Tests\Feature;

use App\Models\pickup_point;
use App\Models\postcode_range;
use App\Models\User;
use App\Services\PickupPointService;
use Database\Seeders\ProvinceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Ophaalpunten worden echt opgezocht: postcode -> coördinaten (PDOK) ->
 * punten in de buurt (OpenStreetMap). In de test doen we alsof.
 */
class PickupPointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProvinceSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overpass  extra of andere antwoorden
     */
    private function fakeApis(array $overpass = []): void
    {
        Http::fake([
            // Adres bij een plek (voor punten zonder adres in OpenStreetMap).
            'api.pdok.nl/*/reverse*' => Http::response(['response' => ['docs' => [
                ['straatnaam' => 'Lijnmarkt', 'huisnummer' => 10, 'huisletter' => 'a', 'postcode' => '3511KG', 'woonplaatsnaam' => 'Utrecht', 'afstand' => 4.2],
            ]]]),
            // Postcode naar coördinaten.
            'api.pdok.nl/*' => Http::response(['response' => ['docs' => [
                ['centroide_ll' => 'POINT(5.11807091 52.09186893)', 'woonplaatsnaam' => 'Utrecht'],
            ]]]),
            ...$overpass,
            'overpass-api.de/*' => Http::response(['elements' => [
                // Verder weg.
                ['type' => 'node', 'id' => 1, 'lat' => 52.1100, 'lon' => 5.1300, 'tags' => [
                    'amenity' => 'parcel_locker', 'brand' => 'DHL', 'name' => 'DHL Pakketautomaat',
                    'addr:street' => 'Steenweg', 'addr:housenumber' => '59', 'addr:postcode' => '3511JN', 'addr:city' => 'Utrecht',
                ]],
                // Dichtbij.
                ['type' => 'way', 'id' => 2, 'center' => ['lat' => 52.0925, 'lon' => 5.1190], 'tags' => [
                    'amenity' => 'post_office', 'brand' => 'PostNL', 'name' => 'Primera Utrecht',
                    'addr:street' => 'Mariastraat', 'addr:housenumber' => '43', 'addr:postcode' => '3511LN', 'addr:city' => 'Utrecht',
                    'opening_hours' => 'Mo-Sa 09:00-18:00; Su off',
                ]],
                // Het dichtstbij, maar zonder adres: dat komt van PDOK.
                ['type' => 'node', 'id' => 3, 'lat' => 52.0919, 'lon' => 5.1181, 'tags' => ['amenity' => 'parcel_locker', 'brand' => 'MyPup']],
            ]]),
        ]);
    }

    private function makePoint(string $osmId, float $lat, float $lon): pickup_point
    {
        return pickup_point::query()->create([
            'osm_id' => $osmId, 'province_id' => postcode_range::provinceFor('3511 AZ')->id, 'name' => $osmId,
            'street' => 'Oudegracht', 'house_number' => '1', 'postal_code' => '3511 AA', 'city' => 'Utrecht',
            'latitude' => $lat, 'longitude' => $lon, 'opening_hours' => 'Openingstijden onbekend',
        ]);
    }

    public function test_real_pickup_points_near_a_postcode_are_found(): void
    {
        $this->fakeApis();

        $this->actingAs(User::factory()->receiver()->create())
            ->get(route('pickup-points.index', ['postcode' => '3511 az']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('pickup-points/index')
                ->where('unavailable', false)
                ->has('points', 3)
                ->where('points.0.name', 'MyPup')
                ->where('points.0.address', 'Lijnmarkt 10a')
                ->where('points.0.postal_code', '3511 KG')
                ->where('points.1.name', 'Primera Utrecht (PostNL)')
                ->where('points.1.address', 'Mariastraat 43')
                ->where('points.1.city', 'Utrecht')
                ->where('points.1.province', 'Utrecht')
                ->where('points.1.opening_hours', 'ma-za 09:00 – 18:00, zo gesloten')
                ->where('points.2.name', 'DHL Pakketautomaat'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/free') && $request['q'] === '3511AZ');
        $this->assertDatabaseHas('pickup_points', ['osm_id' => 'way/2', 'postal_code' => '3511 LN']);
    }

    public function test_stored_points_are_used_without_asking_overpass(): void
    {
        $this->makePoint('node/far', 52.1100, 5.1300);
        $this->makePoint('node/near', 52.0920, 5.1182);
        $this->makePoint('node/other-city', 51.4988, 3.6136);
        $this->fakeApis();

        $points = app(PickupPointService::class)->near('3511 AZ');

        $this->assertSame(['node/near', 'node/far'], $points->pluck('osm_id')->all());
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'overpass'));
    }

    public function test_the_location_of_a_postcode_is_remembered(): void
    {
        $this->makePoint('node/near', 52.0920, 5.1182);
        $this->fakeApis();
        $service = app(PickupPointService::class);

        $service->near('3511 AZ');
        $service->near('3511az');

        Http::assertSentCount(1);
    }

    public function test_another_server_is_tried_when_the_first_one_is_busy(): void
    {
        config(['services.pickup_points.overpass_urls' => ['https://druk.test/api', 'https://overpass-api.de/api/interpreter']]);
        $this->fakeApis(['druk.test/*' => Http::response('at capacity', 502)]);

        $this->assertCount(3, app(PickupPointService::class)->near('3511 AZ'));
    }

    public function test_a_clear_message_when_the_service_is_unavailable(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $this->actingAs(User::factory()->receiver()->create())
            ->get(route('pickup-points.index', ['postcode' => '3511 AZ']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('unavailable', true)
                ->where('points', null));
    }

    public function test_all_pickup_points_of_a_province_can_be_imported(): void
    {
        $this->fakeApis();

        $this->artisan('ophaalpunten:importeren', ['provincie' => 'utrecht'])
            ->expectsOutputToContain('Utrecht: 3 ophaalpunten opgeslagen.')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'overpass') && str_contains($request['data'], '(51.95,4.79,52.31,5.64)'));

        // Nog een keer importeren werkt de punten bij, zonder dubbele.
        $this->artisan('ophaalpunten:importeren', ['provincie' => 'Utrecht'])->assertSuccessful();
        $this->assertSame(3, pickup_point::query()->count());

        $this->artisan('ophaalpunten:importeren', ['provincie' => 'Atlantis'])->assertFailed();
    }

    public function test_opening_hours_are_translated(): void
    {
        $service = app(PickupPointService::class);

        $this->assertSame('ma-vr 08:00 – 20:00, za 09:00 – 17:00, zo gesloten', $service->openingHours('Mo-Fr 08:00-20:00; Sa 09:00-17:00; Su off'));
        $this->assertSame('Altijd open', $service->openingHours('24/7'));
        $this->assertSame('Openingstijden onbekend', $service->openingHours(null));
    }

    public function test_an_invalid_postcode_gives_an_error(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->receiver()->create())
            ->get(route('pickup-points.index', ['postcode' => '12']))
            ->assertSessionHasErrors('postcode');

        Http::assertNothingSent();
    }
}
