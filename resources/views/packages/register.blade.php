{{--
    Verzender: een bestelling van een ontvanger aanmelden. De verzender vult
    gewicht en afmetingen in en ziet meteen de prijs.
--}}
<x-layouts.site title="Pakket aanmelden"
    :breadcrumbs="[['title' => 'Mijn zendingen', 'url' => route('packages.index')], ['title' => $package['tracking_code'], 'url' => route('packages.show', $package['id'])], ['title' => 'Aanmelden', 'url' => route('packages.registration.create', $package['id'])]]">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Pakket aanmelden</h1>
            <p class="text-sm text-muted-foreground">
                Bestelling <span class="font-mono">{{ $package['tracking_code'] }}</span> voor {{ $package['receiver_name'] }}, {{ $package['address'] }}
            </p>
            @if ($package['description'])
                <p class="mt-1 text-sm">Inhoud: {{ $package['description'] }}</p>
            @endif
        </div>

        <form method="POST" action="{{ route('packages.registration.store', $package['id']) }}" data-price-calculator data-rates="{{ json_encode($rates) }}" class="card grid gap-6">
            @csrf
            <x-package-size-fields />

            <div class="flex flex-wrap items-center justify-between gap-4 border-t pt-4">
                <div>
                    <p class="text-sm text-muted-foreground">Prijs</p>
                    <p class="text-2xl font-bold" data-price>–</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('packages.show', $package['id']) }}" class="btn btn-ghost">Annuleren</a>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="clipboard-check" />
                        Aanmelden
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.site>
