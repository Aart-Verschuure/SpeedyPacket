{{-- Distributiecentrum: de pakketten van één centrum, met zoeken en filteren. --}}
@php
    $scopes = ['in-dc' => 'In het DC', 'onderweg' => 'Onderweg naar DC', 'koerier' => 'Bij koerier', 'alle' => 'Alle'];
@endphp
<x-layouts.site :title="$center['name']" :breadcrumbs="[['title' => 'Distributiecentrum', 'url' => route('dc.index')], ['title' => $center['name'], 'url' => route('dc.centers.show', $center['id'])]]">
    <div class="flex flex-col gap-6 p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="flex items-center gap-2 text-2xl font-bold">
                    <x-icon name="warehouse" class="size-6 text-[#3753a2]" />
                    {{ $center['name'] }}
                </h1>
                <p class="text-sm text-muted-foreground">{{ $center['address'] }} · rayon {{ $center['province'] }}</p>
                <p class="text-sm text-muted-foreground">Scan een pakket bij binnenkomst: status en opslaglocatie worden automatisch bepaald.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (count($centers) > 0)
                    {{-- Wisselen van centrum: de keuze opent direct de pagina van dat centrum. --}}
                    <select onchange="window.location = this.value" class="select h-9 font-medium" aria-label="Wissel van distributiecentrum">
                        @foreach ($centers as $c)
                            <option value="{{ route('dc.centers.show', $c->id) }}" @selected($c->id === $center['id'])>{{ $c->name }}</option>
                        @endforeach
                    </select>
                @endif
                <a href="{{ route('dc.tasks.index') }}" class="btn btn-outline">
                    <x-icon name="clipboard-list" />
                    Taken
                    @if ($openTasks > 0)
                        <span class="rounded-full bg-orange-500 px-2 text-xs text-white">{{ $openTasks }}</span>
                    @endif
                </a>
                <a href="{{ route('dc.scan') }}" class="btn btn-lg btn-primary">
                    <x-icon name="scan-line" />
                    Pakket scannen
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('dc.centers.show', $center['id']) }}" class="grid gap-2 sm:grid-cols-[1fr_12rem_12rem_auto]">
            <div class="relative">
                <x-icon name="search" class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input name="zoek" value="{{ $filters['zoek'] }}" placeholder="Trackingcode, pakketnummer of naam" class="input pl-9" aria-label="Zoeken">
            </div>
            <select name="provincie" class="select h-9" aria-label="Provincie">
                <option value="">Alle provincies</option>
                @foreach ($provinces as $p)
                    <option value="{{ $p->id }}" @selected($filters['provincie'] == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <select name="filter" class="select h-9" aria-label="Welke pakketten">
                @foreach ($scopes as $value => $label)
                    <option value="{{ $value }}" @selected($filters['filter'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline">Filteren</button>
        </form>

        @if ($packages->isEmpty())
            <div class="rounded-xl border border-dashed p-10 text-center">
                <x-icon name="package" class="mx-auto size-10 text-muted-foreground" />
                <p class="mt-3 font-medium">Geen pakketten</p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="p-3 font-medium">Trackingcode</th>
                            <th class="p-3 font-medium">Opslaglocatie</th>
                            <th class="hidden p-3 font-medium md:table-cell">Ontvanger</th>
                            <th class="hidden p-3 font-medium lg:table-cell">Bezorgdatum</th>
                            <th class="p-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($packages as $p)
                            <tr class="hover:bg-muted/50">
                                <td class="p-3">
                                    <a href="{{ route('dc.packages.show', $p['id']) }}" class="font-mono font-medium text-[#3753a2] hover:underline">{{ $p['tracking_code'] }}</a>
                                </td>
                                <td class="p-3">
                                    @if ($p['location'])
                                        {{ $p['location'] }}
                                    @else
                                        <span class="text-muted-foreground">{{ $p['province'] }}</span>
                                    @endif
                                </td>
                                <td class="hidden p-3 md:table-cell">{{ $p['receiver_name'] }}, {{ $p['city'] }}</td>
                                <td class="hidden p-3 lg:table-cell">{{ $p['desired_delivery_date'] }}</td>
                                <td class="p-3"><x-status-badge :status="$p['status']" :color="$p['status_color']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{ $packages->links('partials.pagination') }}
    </div>
</x-layouts.site>
