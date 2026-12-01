<?php

namespace App\Services;

use App\Models\pickup_point;
use App\Models\postcode_range;
use App\Support\Postcode;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Echte ophaalpunten (servicepunten, postkantoren en pakketautomaten) uit
 * OpenStreetMap, gezocht op postcode.
 *
 * - Importeren: `php artisan ophaalpunten:importeren` haalt per provincie
 *   alle punten op via de Overpass API en slaat ze op met coördinaten.
 *   Dit draait ook elke week vanzelf (zie routes/console.php).
 * - Zoeken: de postcode wordt omgezet naar coördinaten met de Locatieserver
 *   van PDOK (open data van de overheid). Daarna nemen we de dichtstbijzijnde
 *   punten uit de database. Dat is snel en werkt ook als Overpass druk is.
 * - Staat er in de buurt nog niets in de database, dan zoeken we die ene
 *   plek alsnog live op bij Overpass.
 *
 * Instellingen in .env (optioneel, dit zijn de standaardwaarden):
 *   PDOK_LOCATIESERVER_URL=https://api.pdok.nl/bzk/locatieserver/search/v3_1/free
 *   PDOK_REVERSE_URL=https://api.pdok.nl/bzk/locatieserver/search/v3_1/reverse
 *   OVERPASS_API_URLS=https://overpass-api.de/api/interpreter,https://maps.mail.ru/osm/tools/overpass/api/interpreter
 */
class PickupPointService
{
    /** Punten verder weg dan dit (meters) tonen we niet. */
    private const MAX_DISTANCE = 20000;

    /** Live zoeken: eerst in deze straal (meters), en als dat niets oplevert verder weg. */
    private const RADII = [5000, self::MAX_DISTANCE];

    private const DAYS = [
        'Mo' => 'ma', 'Tu' => 'di', 'We' => 'wo', 'Th' => 'do', 'Fr' => 'vr', 'Sa' => 'za', 'Su' => 'zo',
        'PH' => 'feestdagen', 'off' => 'gesloten', 'closed' => 'gesloten',
    ];

    /**
     * De dichtstbijzijnde ophaalpunten, of null als de gegevens niet
     * opgehaald konden worden (geen internet, dienst niet bereikbaar).
     *
     * @return Collection<int, pickup_point>|null
     */
    public function near(string $postcode, int $limit = 5): ?Collection
    {
        try {
            $location = $this->geocode(Postcode::format($postcode));
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        // Deze postcode bestaat niet.
        if ($location === null) {
            return new Collection;
        }

        $points = $this->storedNear($location);

        if ($points->isEmpty()) {
            foreach (self::RADII as $radius) {
                $elements = $this->overpass($this->aroundQuery($location['lat'], $location['lon'], $radius), 25);

                if ($elements === null) {
                    return null;
                }

                $this->store($elements);
                $points = $this->storedNear($location);

                if ($points->isNotEmpty()) {
                    break;
                }
            }
        }

        return new Collection($points->take($limit)->values()->all());
    }

    /**
     * Importeert alle ophaalpunten binnen een gebied. Geeft het aantal
     * opgeslagen punten terug, of null als geen enkele server antwoordde.
     */
    public function importArea(float $minLat, float $maxLat, float $minLon, float $maxLon): ?int
    {
        $bbox = "{$minLat},{$minLon},{$maxLat},{$maxLon}";
        $query = '[out:json][timeout:180];('
            ."nwr[\"post_office\"]({$bbox});"
            ."nwr[\"amenity\"~\"^(post_office|parcel_locker)$\"]({$bbox});"
            .');out center tags;';

        $elements = $this->overpass($query, 200);

        return $elements === null ? null : $this->store($elements);
    }

    /**
     * De opgeslagen punten binnen MAX_DISTANCE, dichtstbijzijnde eerst.
     *
     * @param  array{lat: float, lon: float, city: string|null}  $origin
     * @return Collection<int, pickup_point>
     */
    private function storedNear(array $origin): Collection
    {
        // Eerst grof filteren met een vierkant (± 0,2 graad), dan precies rekenen.
        return pickup_point::query()
            ->with('province')
            ->whereBetween('latitude', [$origin['lat'] - 0.2, $origin['lat'] + 0.2])
            ->whereBetween('longitude', [$origin['lon'] - 0.3, $origin['lon'] + 0.3])
            ->get()
            ->each(fn (pickup_point $point) => $point->setAttribute(
                'distance',
                $this->distance($origin['lat'], $origin['lon'], (float) $point->latitude, (float) $point->longitude),
            ))
            ->filter(fn (pickup_point $point) => $point->getAttribute('distance') <= self::MAX_DISTANCE)
            ->sortBy(fn (pickup_point $point) => $point->getAttribute('distance'))
            ->values();
    }

    /**
     * Coördinaten van een postcode. Een gevonden postcode onthouden we een
     * maand; een postcode verhuist niet.
     *
     * @return array{lat: float, lon: float, city: string|null}|null
     */
    private function geocode(string $postcode): ?array
    {
        $key = 'postcode-location.'.str_replace(' ', '', $postcode);
        $cached = Cache::get($key);

        if (is_array($cached)) {
            /** @var array{lat: float, lon: float, city: string|null} $cached */
            return $cached;
        }

        $response = Http::timeout(10)->acceptJson()->get(config('services.pickup_points.geocoder_url'), [
            'q' => str_replace(' ', '', $postcode),
            'fq' => 'type:postcode',
            'rows' => 1,
            'fl' => 'centroide_ll,woonplaatsnaam',
        ])->throw();

        $doc = $response->json('response.docs.0');

        if (! is_array($doc) || ! preg_match('/POINT\(([\d.]+) ([\d.]+)\)/', (string) ($doc['centroide_ll'] ?? ''), $m)) {
            return null;
        }

        $location = ['lat' => (float) $m[2], 'lon' => (float) $m[1], 'city' => $doc['woonplaatsnaam'] ?? null];
        Cache::put($key, $location, now()->addMonth());

        return $location;
    }

    private function aroundQuery(float $lat, float $lon, int $radius): string
    {
        $around = "around:{$radius},{$lat},{$lon}";

        return '[out:json][timeout:25];('
            ."nwr({$around})[\"post_office\"];"
            ."nwr({$around})[\"amenity\"~\"^(post_office|parcel_locker)$\"];"
            .');out center tags;';
    }

    /**
     * Stuurt een zoekopdracht naar de Overpass-servers, één voor één tot er
     * een antwoordt (ze zijn soms druk).
     *
     * @return list<array<string, mixed>>|null
     */
    private function overpass(string $query, int $timeout): ?array
    {
        foreach ((array) config('services.pickup_points.overpass_urls') as $url) {
            try {
                $response = Http::timeout($timeout)
                    ->withUserAgent('SpeedyPacket/1.0')
                    ->asForm()
                    ->post($url, ['data' => $query]);
            } catch (Throwable $e) {
                report($e);

                continue;
            }

            $elements = $response->successful() ? $response->json('elements') : null;

            if (is_array($elements)) {
                return array_values($elements);
            }
        }

        return null;
    }

    /**
     * Slaat de bruikbare punten op (of werkt ze bij) en geeft het aantal terug.
     *
     * @param  list<array<string, mixed>>  $elements
     */
    private function store(array $elements): int
    {
        $count = 0;

        foreach ($elements as $element) {
            $tags = $element['tags'] ?? [];
            $lat = $element['lat'] ?? $element['center']['lat'] ?? null;
            $lon = $element['lon'] ?? $element['center']['lon'] ?? null;

            if ($lat === null || $lon === null) {
                continue;
            }

            $osmId = $element['type'].'/'.$element['id'];

            // Zonder volledig adres kan een klant het punt niet vinden. Staat
            // het niet in OpenStreetMap, dan zoeken we het adres op bij PDOK
            // (maar niet opnieuw als we het al eens gevonden hebben).
            $address = $this->addressFromTags($tags)
                ?? pickup_point::query()->where('osm_id', $osmId)->first(['street', 'house_number', 'postal_code', 'city'])?->only(['street', 'house_number', 'postal_code', 'city'])
                ?? $this->addressAt((float) $lat, (float) $lon);

            $province = $address === null ? null : postcode_range::provinceFor($address['postal_code']);

            if ($province === null) {
                continue;
            }

            pickup_point::query()->updateOrCreate(
                ['osm_id' => $osmId],
                [
                    ...$address,
                    'province_id' => $province->id,
                    'name' => $this->name($tags),
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'opening_hours' => $this->openingHours($tags['opening_hours'] ?? null),
                ],
            );

            $count++;
        }

        return $count;
    }

    /**
     * @param  array<string, string>  $tags
     * @return array{street: string, house_number: string, postal_code: string, city: string}|null
     */
    private function addressFromTags(array $tags): ?array
    {
        $city = $tags['addr:city'] ?? $tags['addr:place'] ?? null;

        if ($city === null || empty($tags['addr:street']) || empty($tags['addr:housenumber']) || ! preg_match(Postcode::REGEX, $tags['addr:postcode'] ?? '')) {
            return null;
        }

        return [
            'street' => $tags['addr:street'],
            'house_number' => $tags['addr:housenumber'],
            'postal_code' => Postcode::format($tags['addr:postcode']),
            'city' => $city,
        ];
    }

    /**
     * Het adres op (of vlak bij) een plek, via PDOK. Null als er binnen
     * 75 meter geen adres is of PDOK niet antwoordt.
     *
     * @return array{street: string, house_number: string, postal_code: string, city: string}|null
     */
    private function addressAt(float $lat, float $lon): ?array
    {
        try {
            $doc = Http::timeout(10)->acceptJson()->get(config('services.pickup_points.reverse_url'), [
                'lat' => $lat,
                'lon' => $lon,
                'type' => 'adres',
                'rows' => 1,
                'fl' => 'straatnaam,huisnummer,huisletter,huisnummertoevoeging,postcode,woonplaatsnaam,afstand',
            ])->throw()->json('response.docs.0');
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        if (! is_array($doc) || ($doc['afstand'] ?? INF) > 75 || empty($doc['straatnaam']) || empty($doc['postcode'])) {
            return null;
        }

        $number = ($doc['huisnummer'] ?? '').($doc['huisletter'] ?? '');

        if (! empty($doc['huisnummertoevoeging'])) {
            $number .= '-'.$doc['huisnummertoevoeging'];
        }

        return [
            'street' => $doc['straatnaam'],
            'house_number' => $number,
            'postal_code' => Postcode::format($doc['postcode']),
            'city' => $doc['woonplaatsnaam'] ?? '',
        ];
    }

    /**
     * @param  array<string, string>  $tags
     */
    private function name(array $tags): string
    {
        $name = $tags['name'] ?? $tags['brand'] ?? $tags['operator'] ?? 'Ophaalpunt';
        $brand = $tags['brand'] ?? $tags['post_office:brand'] ?? null;

        if ($brand !== null && ! str_contains(strtolower($name), strtolower($brand))) {
            $name .= " ({$brand})";
        }

        return $name;
    }

    /**
     * Zet openingstijden uit OpenStreetMap ("Mo-Sa 09:00-18:00") om naar
     * het Nederlands ("ma-za 09:00-18:00").
     */
    public function openingHours(?string $hours): string
    {
        if ($hours === null || trim($hours) === '') {
            return 'Openingstijden onbekend';
        }

        if (trim($hours) === '24/7') {
            return 'Altijd open';
        }

        $hours = strtr($hours, self::DAYS);
        $hours = (string) preg_replace('/\s*;\s*/', ', ', $hours);

        return (string) preg_replace('/(\d{2}:\d{2})-(\d{2}:\d{2})/', '$1 – $2', $hours);
    }

    /**
     * Afstand in meters tussen twee coördinaten (haversine).
     */
    private function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
