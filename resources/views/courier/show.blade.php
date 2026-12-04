{{--
    Koerier: een pakket bekijken en afleveren. De koerier kan niets aan de
    gegevens veranderen; hij kiest alleen waar hij het pakket heeft afgeleverd.
--}}
@use('App\Support\Format')
@php
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode("{$package['address']}, {$package['postal_code']} {$package['city']}");
    $deliveredTo = old('delivered_to', 'receiver');
@endphp
<x-layouts.site :title="'Bezorgen '.$package['tracking_code']" :breadcrumbs="[['title' => 'Mijn rit', 'url' => route('courier.index')], ['title' => $package['address'], 'url' => route('courier.packages.show', $package['id'])]]">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-5 p-2 sm:p-4">
        @if ($scanned)
            <p class="flex items-center gap-2 rounded-lg bg-green-50 p-3 text-sm font-medium text-green-800 dark:bg-green-500/10 dark:text-green-300">
                <x-icon name="scan-line" />
                QR-code gescand: dit is het juiste pakket.
            </p>
        @endif

        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-2xl font-bold">{{ $package['address'] }}</p>
                <p class="text-muted-foreground">{{ $package['postal_code'] }} {{ $package['city'] }}</p>
                <p class="mt-1 font-medium">{{ $package['receiver_name'] }}</p>
                <p class="text-sm text-muted-foreground">{{ Format::timeSlot($package['time_slot']) }}@if ($package['weight_kg']) · {{ $package['weight_kg'] }} kg @endif</p>
            </div>
            <x-status-badge :status="$package['status']" :color="$package['status_color']" />
        </div>

        <div class="grid grid-cols-2 gap-2">
            <a href="{{ $mapsUrl }}" target="_blank" rel="noreferrer" class="btn btn-lg btn-outline"><x-icon name="map-pin" />Route</a>
            @if ($package['phone'])
                <a href="tel:{{ $package['phone'] }}" class="btn btn-lg btn-outline"><x-icon name="phone" />Bellen</a>
            @else
                <button type="button" class="btn btn-lg btn-outline" disabled><x-icon name="phone" />Geen nummer</button>
            @endif
        </div>

        <p class="font-mono text-sm text-muted-foreground">{{ $package['tracking_code'] }}</p>

        <x-deviation-list :deviations="$package['deviations']" />

        @if ($canDeliver)
            <form method="POST" action="{{ route('courier.packages.deliver', $package['id']) }}" class="grid gap-4 rounded-xl border p-4">
                @csrf
                <h2 class="text-lg font-bold">Afleveren</h2>
                <fieldset class="grid gap-2">
                    <legend class="mb-1 text-sm font-medium">Afgeleverd bij</legend>
                    @foreach ($deliveredToOptions as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg border p-4 has-checked:border-[#3753a2] has-checked:bg-[#3753a2]/5">
                            <input type="radio" name="delivered_to" value="{{ $value }}" @checked($deliveredTo === $value) class="size-5 accent-[#3753a2]">
                            {{ $label }}
                        </label>
                    @endforeach
                    <x-input-error for="delivered_to" />
                </fieldset>

                {{-- Alleen zichtbaar bij "Buren" of "Ophaalpunt" (zie initShowIf in ui.js). --}}
                <div class="grid gap-2" data-show-if="delivered_to=neighbor">
                    <label for="delivered_note_neighbor" class="label">Bij welke buren?</label>
                    <input id="delivered_note_neighbor" name="delivered_note" value="{{ old('delivered_note') }}" placeholder="Bijv. huisnummer 14" required class="input">
                    <x-input-error for="delivered_note" />
                </div>

                <div class="grid gap-2" data-show-if="delivered_to=package_pickup">
                    <label for="delivered_note_pickup" class="label">Welk ophaalpunt?</label>
                    <select id="delivered_note_pickup" name="delivered_note" required class="select h-11">
                        @foreach ($pickupPoints as $p)
                            <option value="{{ $p['label'] }}">{{ $p['label'] }}</option>
                        @endforeach
                    </select>
                    <x-input-error for="delivered_note" />
                </div>

                <button type="submit" class="btn btn-lg h-14 bg-green-600 text-base text-white hover:bg-green-700">
                    <x-icon name="check-circle-2" class="size-5" />
                    Pakket afgeleverd
                </button>
            </form>
        @endif

        @if (! $canDeliver && ! $package['delivered_at'])
            <p class="rounded-lg bg-muted p-3 text-sm">Dit pakket breng je naar het lokale verzamelpunt. Daar wordt het gescand.</p>
        @endif

        <details class="rounded-xl border p-4">
            <summary class="cursor-pointer font-semibold">Afwijking melden</summary>
            <div class="mt-3">
                <x-deviation-form :package-id="$package['id']" :types="$deviationTypes" />
            </div>
        </details>

        <a href="{{ route('courier.index') }}" class="btn btn-ghost">Terug naar mijn rit</a>
    </div>
</x-layouts.site>
