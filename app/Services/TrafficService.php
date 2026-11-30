<?php

namespace App\Services;

use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Haalt de actuele verkeerssituatie (files, ongevallen, afsluitingen en
 * wegwerkzaamheden) op bij het NDW, het Nationaal Dataportaal Wegverkeer
 * van de overheid, zodat de koerier kan anticiperen op zijn route.
 *
 * De gegevens zijn open data: er is geen sleutel nodig. Het NDW zet elke
 * minuut een nieuw bestand online in het Europese DATEX II-formaat (XML):
 * https://opendata.ndw.nu/actueel_beeld.xml.gz
 *
 * Instelling in .env (optioneel, dit is de standaardwaarde):
 *   TRAFFIC_API_URL=https://opendata.ndw.nu/actueel_beeld.xml.gz
 *
 * Is het NDW niet bereikbaar, dan krijgt de koerier de melding dat er geen
 * verkeersinformatie beschikbaar is; de rest van de pagina werkt gewoon.
 */
class TrafficService
{
    /** Zoveel meldingen per provincie laten we maximaal zien. */
    public const MAX_ITEMS = 15;

    /**
     * Ruwe grenzen (breedte- en lengtegraad) van elke provincie, om de
     * meldingen te filteren op het rayon van de koerier.
     *
     * @var array<string, array{0: float, 1: float, 2: float, 3: float}> [min lat, max lat, min lon, max lon]
     */
    public const PROVINCE_BOUNDS = [
        'Groningen' => [52.84, 53.56, 6.17, 7.23],
        'Friesland' => [52.80, 53.50, 5.33, 6.43],
        'Drenthe' => [52.61, 53.21, 6.12, 7.10],
        'Overijssel' => [52.18, 52.85, 5.78, 7.07],
        'Flevoland' => [52.25, 52.88, 5.10, 6.00],
        'Gelderland' => [51.73, 52.52, 5.11, 6.83],
        'Utrecht' => [51.95, 52.31, 4.79, 5.64],
        'Noord-Holland' => [52.18, 53.20, 4.48, 5.33],
        'Zuid-Holland' => [51.67, 52.33, 3.84, 5.00],
        'Zeeland' => [51.20, 51.88, 3.36, 4.30],
        'Noord-Brabant' => [51.22, 51.83, 4.20, 6.04],
        'Limburg' => [50.75, 51.78, 5.56, 6.23],
    ];

    /**
     * De soorten meldingen, op volgorde van belang voor de koerier.
     *
     * @var list<string>
     */
    public const TYPES = ['File', 'Ongeval', 'Obstakel', 'Afsluiting', 'Wegwerkzaamheden'];

    /**
     * Vertalingen van de DATEX II-codes naar een korte Nederlandse tekst.
     *
     * @var array<string, string>
     */
    private const DESCRIPTIONS = [
        'slowTraffic' => 'Langzaam rijdend verkeer',
        'queuingTraffic' => 'File',
        'stationaryTraffic' => 'Stilstaand verkeer',
        'heavyTraffic' => 'Druk verkeer',
        'roadClosed' => 'Weg afgesloten',
        'carriagewayClosures' => 'Rijbaan afgesloten',
        'laneClosures' => 'Rijstrook afgesloten',
        'brokenDownVehicle' => 'Pechgeval',
        'roadMaintenance' => 'Onderhoud aan de weg',
        'constructionWork' => 'Bouwwerkzaamheden',
    ];

    private const NAMESPACES = [
        'sit' => 'http://datex2.eu/schema/3/situation',
        'com' => 'http://datex2.eu/schema/3/common',
        'loc' => 'http://datex2.eu/schema/3/locationReferencing',
        'xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
    ];

    /**
     * De verkeersmeldingen in een provincie, de belangrijkste eerst.
     *
     * @return array{available: bool, total: int, items: list<array{type: string, description: string, delay_minutes: int|null, length_km: float|null, until: string|null, lat: float, lon: float}>}
     */
    public function incidentsFor(string $province): array
    {
        $all = $this->fetch();

        if ($all === null) {
            return ['available' => false, 'total' => 0, 'items' => []];
        }

        $bounds = self::PROVINCE_BOUNDS[$province] ?? null;

        $items = array_values(array_filter($all, fn (array $item) => $bounds === null
            || ($item['lat'] >= $bounds[0] && $item['lat'] <= $bounds[1]
                && $item['lon'] >= $bounds[2] && $item['lon'] <= $bounds[3])));

        // Eerst op soort (files en ongevallen bovenaan), dan op vertraging.
        usort($items, fn (array $a, array $b) => [array_search($a['type'], self::TYPES, true), -($a['delay_minutes'] ?? 0)]
            <=> [array_search($b['type'], self::TYPES, true), -($b['delay_minutes'] ?? 0)]);

        return [
            'available' => true,
            'total' => count($items),
            'items' => array_slice($items, 0, self::MAX_ITEMS),
        ];
    }

    /**
     * Alle actuele meldingen in Nederland. Wordt 5 minuten bewaard, zodat we
     * het bestand niet bij elke pagina opnieuw downloaden.
     *
     * @return list<array{type: string, description: string, delay_minutes: int|null, length_km: float|null, until: string|null, lat: float, lon: float}>|null null als er geen gegevens zijn
     */
    private function fetch(): ?array
    {
        $url = config('services.traffic.url');

        if (! is_string($url) || $url === '') {
            return null;
        }

        $cached = Cache::get('traffic.incidents');

        if (is_array($cached)) {
            /** @var list<array{type: string, description: string, delay_minutes: int|null, length_km: float|null, until: string|null, lat: float, lon: float}> $cached */
            return $cached;
        }

        try {
            $response = Http::timeout(10)->get($url);

            if (! $response->successful()) {
                return null;
            }

            $items = $this->parse($response->body());
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        // Alleen een gelukt resultaat bewaren; bij een fout proberen we het de volgende keer opnieuw.
        Cache::put('traffic.incidents', $items, now()->addMinutes(5));

        return $items;
    }

    /**
     * Zet het DATEX II-bestand van het NDW om naar een simpele lijst.
     * Het bestand mag ingepakt (.gz) of gewoon XML zijn.
     *
     * @return list<array{type: string, description: string, delay_minutes: int|null, length_km: float|null, until: string|null, lat: float, lon: float}>
     */
    public function parse(string $body, ?CarbonInterface $now = null): array
    {
        $now ??= now();

        // Een gz-bestand begint met de bytes 1f 8b.
        if (str_starts_with($body, "\x1f\x8b")) {
            $body = (string) gzdecode($body);
        }

        $dom = new DOMDocument;

        if ($body === '' || ! @$dom->loadXML($body, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new \RuntimeException('Het verkeersbestand van het NDW kon niet worden gelezen.');
        }

        $xpath = new DOMXPath($dom);

        foreach (self::NAMESPACES as $prefix => $uri) {
            $xpath->registerNamespace($prefix, $uri);
        }

        $items = [];

        foreach ($xpath->query('//sit:situationRecord') ?: [] as $record) {
            if ($record instanceof DOMElement && ($item = $this->parseRecord($xpath, $record, $now)) !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * Eén melding uit het bestand, of null als hij niet relevant is.
     *
     * @return array{type: string, description: string, delay_minutes: int|null, length_km: float|null, until: string|null, lat: float, lon: float}|null
     */
    private function parseRecord(DOMXPath $xpath, DOMElement $record, CarbonInterface $now): ?array
    {
        $text = fn (string $query): ?string => $this->text($xpath, $query, $record);

        $recordType = preg_replace('/^.*:/', '', $record->getAttributeNS(self::NAMESPACES['xsi'], 'type')) ?? '';
        $cause = $text('sit:cause/sit:causeType');
        $managementType = $text('sit:roadOrCarriagewayOrLaneManagementType');

        $type = match (true) {
            $recordType === 'AbnormalTraffic' => 'File',
            $recordType === 'Accident' => 'Ongeval',
            in_array($recordType, ['VehicleObstruction', 'GeneralObstruction'], true) => 'Obstakel',
            $recordType === 'RoadOrCarriagewayOrLaneManagement' && in_array($managementType, ['roadClosed', 'carriagewayClosures'], true) => 'Afsluiting',
            $recordType === 'RoadOrCarriagewayOrLaneManagement' || in_array($cause, ['roadMaintenance', 'constructionWork'], true) => 'Wegwerkzaamheden',
            // Snelheidsbeperkingen, omleidingen e.d. zijn voor de koerier niet nodig.
            default => null,
        };

        if ($type === null || $text('sit:validity/com:validityStatus') === 'suspended') {
            return null;
        }

        // Alleen meldingen die nu gelden.
        $start = $text('sit:validity/com:validityTimeSpecification/com:overallStartTime');
        $end = $text('sit:validity/com:validityTimeSpecification/com:overallEndTime');

        if (($start !== null && Carbon::parse($start)->isAfter($now)) || ($end !== null && Carbon::parse($end)->isBefore($now))) {
            return null;
        }

        [$lat, $lon] = $this->position($xpath, $record);

        if ($lat === null || $lon === null) {
            return null;
        }

        $comment = $text('sit:generalPublicComment//com:value[@lang="nl"]') ?: $text('sit:cause/sit:causeDescription//com:value[@lang="nl"]');
        $code = $text('sit:abnormalTrafficType') ?? $managementType ?? $text('sit:vehicleObstructionType') ?? $cause;

        $delay = $text('sit:impact/sit:delays/sit:delayTimeValue');
        $queue = $text('sit:queueLength');

        return [
            'type' => $type,
            'description' => $comment ?: (self::DESCRIPTIONS[$code ?? ''] ?? $type),
            'delay_minutes' => is_numeric($delay) ? (int) round((float) $delay / 60) : null,
            'length_km' => is_numeric($queue) ? round((float) $queue / 1000, 1) : null,
            'until' => $end !== null ? Carbon::parse($end)->toIso8601String() : null,
            'lat' => $lat,
            'lon' => $lon,
        ];
    }

    /**
     * Het (begin)punt van een melding: een los punt, of het eerste punt van
     * een lijn over de weg.
     *
     * @return array{0: float|null, 1: float|null}
     */
    private function position(DOMXPath $xpath, DOMElement $record): array
    {
        $lat = $this->text($xpath, './/loc:pointCoordinates/loc:latitude', $record);
        $lon = $this->text($xpath, './/loc:pointCoordinates/loc:longitude', $record);

        if (is_numeric($lat) && is_numeric($lon)) {
            return [(float) $lat, (float) $lon];
        }

        // Een lijn is een rij getallen: "lat lon lat lon ...".
        $numbers = preg_split('/\s+/', $this->text($xpath, './/loc:posList', $record) ?? '') ?: [];

        if (count($numbers) >= 2 && is_numeric($numbers[0]) && is_numeric($numbers[1])) {
            return [(float) $numbers[0], (float) $numbers[1]];
        }

        return [null, null];
    }

    /**
     * De tekst van het eerste element dat bij de zoekopdracht past.
     */
    private function text(DOMXPath $xpath, string $query, DOMElement $context): ?string
    {
        $nodes = $xpath->query($query, $context);
        $node = $nodes !== false ? $nodes->item(0) : null;

        return $node instanceof DOMElement ? trim($node->textContent) : null;
    }
}
