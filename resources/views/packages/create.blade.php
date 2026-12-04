{{-- Verzender: een nieuw pakket aanmelden. De prijs verschijnt direct (price-calculator.js). --}}
<x-layouts.site title="Pakket aanmelden" :breadcrumbs="[['title' => 'Mijn zendingen', 'url' => route('packages.index')], ['title' => 'Pakket aanmelden', 'url' => route('packages.create')]]">
    <div class="mx-auto w-full max-w-5xl p-4">
        <h1 class="text-2xl font-bold">Pakket aanmelden</h1>
        <p class="text-sm text-muted-foreground">Vul de gegevens van de ontvanger en het pakket in.</p>

        <form method="POST" action="{{ route('packages.store') }}" data-price-calculator data-rates="{{ json_encode($rates) }}" class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
            @csrf
            <div class="card grid gap-6">
                <x-delivery-fields />

                <div class="grid gap-2">
                    <label for="receiver_email" class="label">E-mailadres ontvanger</label>
                    <input id="receiver_email" name="receiver_email" type="email" value="{{ old('receiver_email') }}" placeholder="naam@voorbeeld.nl" class="input">
                    <p class="text-xs text-muted-foreground">Hierheen sturen we de e-mail met de track &amp; trace-code.</p>
                    <x-input-error for="receiver_email" />
                </div>

                <x-package-size-fields :size="$prefill" />
            </div>

            {{-- Samenvatting --}}
            <aside class="card h-fit space-y-4 lg:sticky lg:top-4">
                <h2 class="font-semibold">Samenvatting</h2>

                <div class="text-sm">
                    <p class="text-muted-foreground">Afzender</p>
                    <p class="font-medium">{{ $sender['name'] }}</p>
                    @if ($sender['address'])
                        <p>{{ $sender['address'] }}</p>
                    @else
                        <p class="text-muted-foreground">Nog geen adres. <a href="{{ route('profile.edit') }}" class="text-[#3753a2] underline">Vul je adres in</a></p>
                    @endif
                </div>

                <x-price-summary />

                <p class="flex gap-2 rounded-lg bg-muted p-3 text-xs text-muted-foreground">
                    <x-icon name="info" class="size-4 shrink-0" />
                    Betalen is nog niet gekoppeld. De bestelling wordt direct als betaald aangemerkt.
                </p>

                <button type="submit" class="btn btn-primary w-full">Pakket aanmelden</button>
                <a href="{{ route('packages.index') }}" class="btn btn-outline w-full">Annuleren</a>
            </aside>
        </form>
    </div>
</x-layouts.site>
