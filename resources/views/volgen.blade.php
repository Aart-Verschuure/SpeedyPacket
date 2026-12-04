{{-- Een pakket volgen met trackingcode, postcode en huisnummer. --}}
@use('App\Support\Format')
<x-layouts.site title="Pakket volgen" :breadcrumbs="[['title' => 'Pakket volgen', 'url' => route('volgen')]]">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Pakket volgen</h1>
            <p class="text-sm text-muted-foreground">Vul je trackingcode in, en ter controle de postcode en het huisnummer van het bezorgadres.</p>
        </div>

        <form method="GET" action="{{ route('volgen') }}" class="card grid gap-4">
            <div class="grid gap-4 sm:grid-cols-[1fr_9rem_7rem]">
                <div class="grid gap-2">
                    <label for="code" class="label">Trackingcode</label>
                    <div class="relative">
                        <x-icon name="search" class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <input id="code" name="code" value="{{ $code }}" placeholder="Bijv. SP123456789012" required class="input pl-9 font-mono">
                    </div>
                    <x-input-error for="code" />
                </div>
                <div class="grid gap-2">
                    <label for="postcode" class="label">Postcode</label>
                    <input id="postcode" name="postcode" value="{{ $postcode }}" placeholder="1234 AB" required class="input">
                    <x-input-error for="postcode" />
                </div>
                <div class="grid gap-2">
                    <label for="huisnummer" class="label">Huisnummer</label>
                    <input id="huisnummer" name="huisnummer" value="{{ $houseNumber }}" placeholder="12a" required class="input">
                    <x-input-error for="huisnummer" />
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="flex items-center gap-2 text-xs text-muted-foreground">
                    <x-icon name="shield-check" class="size-4 text-[#3753a2]" />
                    Postcode en huisnummer zijn een extra controle, zodat alleen jij je pakket kunt volgen.
                </p>
                <button type="submit" class="btn btn-primary">Volgen</button>
            </div>
        </form>

        @if ($searched && ! $package && $code !== '' && $postcode !== '' && $houseNumber !== '')
            <div class="rounded-xl border border-dashed p-8 text-center">
                <x-icon name="package-search" class="mx-auto size-10 text-muted-foreground" />
                <p class="mt-3 font-medium">Geen pakket gevonden</p>
                <p class="text-sm text-muted-foreground">De combinatie van trackingcode, postcode en huisnummer klopt niet. Controleer de gegevens en probeer het opnieuw.</p>
            </div>
        @endif

        @if ($package)
            <div class="rounded-xl border">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b p-6">
                    <div>
                        <p class="text-xs text-muted-foreground uppercase">Trackingcode</p>
                        <p class="font-mono text-lg font-semibold">{{ $package['tracking_code'] }}</p>
                        <p class="text-sm text-muted-foreground">Bezorging in {{ $package['city'] }}</p>
                    </div>
                    <x-status-badge :status="$package['status']" :color="$package['status_color']" />
                </div>

                <div class="border-b p-6">
                    <x-package-progress :step="$package['step']" />
                </div>

                <div class="grid gap-4 border-b p-6 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-muted-foreground uppercase">{{ $package['delivered_at'] ? 'Bezorgd op' : 'Verwachte bezorging' }}</p>
                        <p class="font-semibold">{{ $package['delivered_at'] ?? $package['expected_delivery_date'] ?? 'Nog niet bekend' }}</p>
                        @if (! $package['delivered_at'])
                            <p class="text-sm text-muted-foreground">{{ Format::timeSlot($package['time_slot']) }}</p>
                        @endif
                    </div>
                    @if ($package['delivered_to'])
                        <div>
                            <p class="text-xs text-muted-foreground uppercase">Afgeleverd bij</p>
                            <p class="font-semibold">{{ Format::deliveredTo($package['delivered_to']) }}</p>
                        </div>
                    @endif
                </div>

                <div class="p-6">
                    <h2 class="mb-4 font-semibold">Statusgeschiedenis</h2>
                    <x-status-timeline :logs="$package['logs']" />
                </div>
            </div>
        @endif
    </div>
</x-layouts.site>
