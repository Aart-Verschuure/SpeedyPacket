{{--
    Verkeersinformatie voor de koerier: een kaart (traffic-map.js) en per
    provincie de belangrijkste meldingen. Apart van de rit, zodat die lijst kort blijft.
--}}
@php
    $traffic = collect($traffic);
    $colors = ['File' => '#dc4a26', 'Ongeval' => '#ff0000', 'Obstakel' => '#ff6a00', 'Afsluiting' => '#d2d906', 'Wegwerkzaamheden' => '#d9ab06'];
    $icons = [
        'File' => ['traffic-cone', 'text-red-600'],
        'Ongeval' => ['car-front', 'text-red-600'],
        'Obstakel' => ['triangle-alert', 'text-orange-500'],
        'Afsluiting' => ['ban', 'text-amber-600'],
        'Wegwerkzaamheden' => ['construction', 'text-amber-600'],
    ];

    // Vertraging, lengte en tot wanneer, bijv. "+12 min · 3.5 km · tot 4 dec. 18:00".
    $details = fn (array $item) => collect([
        $item['delay_minutes'] !== null ? "+{$item['delay_minutes']} min" : null,
        $item['length_km'] !== null ? "{$item['length_km']} km" : null,
        $item['until'] ? 'tot '.\Illuminate\Support\Carbon::parse($item['until'])->timezone(config('app.timezone'))->locale('nl')->translatedFormat('j M H:i') : null,
    ])->filter()->implode(' · ');

    // Gegevens voor de kaart: alle meldingen (met kleur en tekst) en de rayons.
    $mapData = [
        'incidents' => $traffic->flatMap(fn ($area) => $area['items'])->map(fn ($item) => [
            'lat' => $item['lat'],
            'lon' => $item['lon'],
            'type' => $item['type'],
            'description' => $item['description'],
            'details' => $details($item),
            'color' => $colors[$item['type']] ?? '#dc4a26',
        ])->values(),
        'areas' => $traffic->pluck('bounds')->filter()->values(),
    ];
@endphp
@push('head')
    @vite('node_modules/leaflet/dist/leaflet.css')
@endpush
<x-layouts.site title="Verkeersinformatie" :breadcrumbs="[['title' => 'Mijn rit', 'url' => route('courier.index')], ['title' => 'Verkeersinformatie', 'url' => route('courier.traffic')]]">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 p-2 sm:p-4">
        <section>
            <h1 class="flex items-center gap-2 text-2xl font-bold">
                <x-icon name="traffic-cone" class="size-6 text-orange-500" />
                Verkeersinformatie
            </h1>
            <p class="mb-4 text-sm text-muted-foreground">Files, ongevallen en wegwerkzaamheden in je rayon en in de provincies waar je pakketten heen moeten. Bron: NDW.</p>

            @if ($traffic->isEmpty())
                <p class="text-sm text-muted-foreground">Geen rayon bekend.</p>
            @endif

            @if ($traffic->contains('available', true))
                <div class="mb-3 grid gap-2">
                    {{-- isolate: anders komt de kaart (z-index 400+) over het menu heen. --}}
                    <div class="isolate overflow-hidden rounded-xl border">
                        <div class="h-72 w-full animate-pulse bg-muted sm:h-96" data-traffic-map data-map="{{ json_encode($mapData) }}"></div>
                    </div>
                    <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                        @foreach (['File / ongeval' => $colors['File'], 'Obstakel' => $colors['Obstakel'], 'Afsluiting / werkzaamheden' => $colors['Afsluiting']] as $label => $color)
                            <li class="flex items-center gap-1.5"><span class="size-3 rounded-full" style="background-color: {{ $color }}"></span>{{ $label }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-3">
                @foreach ($traffic as $area)
                    <div class="rounded-xl border p-4">
                        <h3 class="mb-2 font-semibold">{{ $area['province'] }}</h3>
                        @if (! $area['available'])
                            <p class="text-sm text-muted-foreground">Verkeersinformatie is op dit moment niet beschikbaar.</p>
                        @elseif (count($area['items']) === 0)
                            <p class="text-sm text-green-700 dark:text-green-400">Geen files of wegwerkzaamheden gemeld.</p>
                        @else
                            <ul class="grid gap-3">
                                @foreach ($area['items'] as $item)
                                    @php([$icon, $iconClass] = $icons[$item['type']] ?? ['triangle-alert', 'text-orange-500'])
                                    <li class="flex gap-3 text-sm">
                                        <x-icon :name="$icon" class="mt-0.5 size-4 shrink-0 {{ $iconClass }}" />
                                        <div class="min-w-0">
                                            <p class="font-medium">{{ $item['type'] }}@if ($item['description'] !== $item['type']): {{ $item['description'] }}@endif</p>
                                            <p class="text-muted-foreground">{{ $details($item) }}</p>
                                            <a href="https://www.openstreetmap.org/?mlat={{ $item['lat'] }}&mlon={{ $item['lon'] }}#map=15/{{ $item['lat'] }}/{{ $item['lon'] }}" target="_blank" rel="noreferrer" class="inline-flex items-center gap-1 text-[#3753a2] underline-offset-2 hover:underline">
                                                Bekijk op kaart
                                                <x-icon name="external-link" class="size-3" />
                                            </a>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($area['available'] && $area['total'] > count($area['items']))
                            <p class="mt-3 text-xs text-muted-foreground">De {{ count($area['items']) }} belangrijkste van {{ $area['total'] }} meldingen. Bron: NDW.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts.site>
