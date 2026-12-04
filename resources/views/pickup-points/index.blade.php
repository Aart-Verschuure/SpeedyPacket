{{-- Ontvanger: ophaalpunten zoeken in de buurt van een postcode. --}}
<x-layouts.site title="Ophaalpunt vinden" :breadcrumbs="[['title' => 'Dashboard', 'url' => route('dashboard')], ['title' => 'Ophaalpunt vinden', 'url' => route('pickup-points.index')]]">
    <div class="flex flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Ophaalpunt vinden</h1>
            <p class="text-sm text-muted-foreground">Vul je postcode in en zie de ophaalpunten bij jou in de buurt. Niet thuis? Dan kan de koerier je pakket hier afleveren.</p>
        </div>

        <form method="GET" action="{{ route('pickup-points.index') }}" class="grid gap-2 sm:max-w-md">
            <label for="postcode" class="label">Postcode</label>
            <div class="flex gap-2">
                <div class="relative flex-1">
                    <x-icon name="search" class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <input id="postcode" name="postcode" value="{{ $postcode }}" placeholder="1234 AB" required class="input pl-9">
                </div>
                <button type="submit" class="btn btn-primary">Zoeken</button>
            </div>
            <x-input-error for="postcode" />
        </form>

        @if ($unavailable)
            <p class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 sm:max-w-md dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                De ophaalpunten kunnen nu niet worden opgehaald. Probeer het over een paar minuten opnieuw.
            </p>
        @endif

        @if ($points !== null && count($points) === 0)
            <p class="text-sm text-muted-foreground">Geen ophaalpunten gevonden bij {{ strtoupper($postcode) }}. Controleer de postcode.</p>
        @endif

        @if ($points !== null && count($points) > 0)
            <div>
                <h2 class="mb-3 font-semibold">Ophaalpunten bij {{ strtoupper($postcode) }}</h2>
                <ul class="grid gap-4 md:grid-cols-2">
                    @foreach ($points as $point)
                        <li class="flex gap-4 rounded-xl border p-5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-500 dark:bg-orange-500/10">
                                <x-icon name="map-pin" class="size-5" />
                            </span>
                            <div>
                                <p class="font-semibold">
                                    {{ $point['name'] }}
                                    @if ($loop->first)
                                        <span class="ml-2 rounded-full bg-[#3753a2]/10 px-2 py-0.5 text-xs font-medium text-[#3753a2]">Dichtstbij</span>
                                    @endif
                                </p>
                                <p class="text-sm">{{ $point['address'] }}, {{ $point['postal_code'] }} {{ $point['city'] }}</p>
                                @if ($point['province'])
                                    <p class="text-sm text-muted-foreground">{{ $point['province'] }}</p>
                                @endif
                                <p class="mt-2 flex items-center gap-1.5 text-sm text-muted-foreground">
                                    <x-icon name="clock" class="size-4" />
                                    {{ $point['opening_hours'] }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-muted-foreground">Servicepunten, postkantoren en pakketautomaten uit OpenStreetMap (© OpenStreetMap-bijdragers).</p>
            </div>
        @endif
    </div>
</x-layouts.site>
