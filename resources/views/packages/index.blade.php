{{-- Verzender: overzicht van alle zendingen, met zoeken en filteren. --}}
@php
    $isFiltered = $search !== '' || $filters['datum'] !== '' || $filters['status'] !== null;
@endphp
<x-layouts.site title="Mijn zendingen" :breadcrumbs="[['title' => 'Mijn zendingen', 'url' => route('packages.index')]]">
    <div class="flex flex-col gap-6 p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Mijn zendingen</h1>
                <p class="text-sm text-muted-foreground">Alle pakketten die je hebt aangemeld of die bij je besteld zijn.</p>
            </div>
            <a href="{{ route('packages.create') }}" class="btn btn-primary">
                <x-icon name="send" />
                Pakket aanmelden
            </a>
        </div>

        @if ($toRegister > 0)
            <p class="rounded-lg border-2 border-orange-300 bg-orange-50 p-4 text-sm font-medium dark:bg-orange-500/10">
                Er {{ $toRegister === 1 ? 'is 1 nieuwe bestelling' : "zijn {$toRegister} nieuwe bestellingen" }}
                die je nog moet aanmelden. Ze staan hieronder met het label “Aanmelden”.
            </p>
        @endif

        <form method="GET" action="{{ route('packages.index') }}" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_11rem_14rem_auto_auto]">
            <div class="relative">
                <x-icon name="search" class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input name="zoek" value="{{ $search }}" placeholder="Zoek op trackingcode, naam of plaats" class="input pl-9" aria-label="Zoeken">
            </div>
            <input type="date" name="datum" value="{{ $filters['datum'] }}" class="input" aria-label="Bezorgdatum" title="Bezorgdatum">
            <select name="status" class="select h-9" aria-label="Status">
                <option value="">Alle statussen</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s['id'] }}" @selected($filters['status'] == $s['id'])>{{ $s['name'] }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline">Filteren</button>
            @if ($isFiltered)
                <a href="{{ route('packages.index') }}" class="btn btn-ghost">Wissen</a>
            @endif
        </form>

        @if ($packages->isEmpty())
            <div class="rounded-xl border border-dashed p-10 text-center">
                <x-icon name="package" class="mx-auto size-10 text-muted-foreground" />
                <p class="mt-3 font-medium">{{ $isFiltered ? 'Geen zendingen gevonden met deze filters' : 'Je hebt nog geen pakketten aangemeld' }}</p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="p-3 font-medium">Trackingcode</th>
                            <th class="p-3 font-medium">Ontvanger</th>
                            <th class="hidden p-3 font-medium md:table-cell">Adres</th>
                            <th class="hidden p-3 font-medium sm:table-cell">Bezorgdatum</th>
                            <th class="p-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($packages as $p)
                            <tr class="transition hover:bg-muted/50">
                                <td class="p-3">
                                    <a href="{{ route('packages.show', $p['id']) }}" class="font-mono font-medium text-[#3753a2] hover:underline">{{ $p['tracking_code'] }}</a>
                                </td>
                                <td class="p-3">{{ $p['receiver_name'] }}</td>
                                <td class="hidden p-3 text-muted-foreground md:table-cell">{{ $p['address'] }}, {{ $p['postal_code'] }} {{ $p['city'] }}</td>
                                <td class="hidden p-3 sm:table-cell">{{ $p['desired_delivery_date'] }}</td>
                                <td class="p-3">
                                    @if ($p['needs_registration'])
                                        <span class="rounded-full bg-orange-500 px-2.5 py-0.5 text-xs font-semibold text-white">Aanmelden</span>
                                    @else
                                        <x-status-badge :status="$p['status']" :color="$p['status_color']" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{ $packages->links('partials.pagination') }}
    </div>
</x-layouts.site>
