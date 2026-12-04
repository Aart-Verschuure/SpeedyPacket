{{--
    Verzender: de zending zoals de verzender hem ziet. Zijn eigen gegevens en
    de status, niet de opslaglocatie of de contactgegevens van de ontvanger.
--}}
@use('App\Support\Format')
<x-layouts.site :title="'Zending '.$package['tracking_code']"
    :breadcrumbs="[['title' => 'Mijn zendingen', 'url' => route('packages.index')], ['title' => $package['tracking_code'], 'url' => route('packages.show', $package['id'])]]">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm text-muted-foreground">Trackingcode</p>
                <div class="flex items-center gap-2">
                    <h1 class="font-mono text-2xl font-bold">{{ $package['tracking_code'] }}</h1>
                    <button type="button" data-copy="{{ $package['tracking_code'] }}" title="Trackingcode kopiëren" class="rounded-md p-1.5 text-muted-foreground transition hover:bg-muted hover:text-foreground" aria-label="Trackingcode kopiëren">
                        <x-icon name="copy" class="size-4" />
                    </button>
                </div>
            </div>
            <x-status-badge :status="$package['status']" :color="$package['status_color']" />
        </div>

        @if ($can['register'])
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border-2 border-orange-300 bg-orange-50 p-5 dark:bg-orange-500/10">
                <div>
                    <p class="font-semibold">Nieuwe bestelling: meld het pakket aan</p>
                    <p class="text-sm text-muted-foreground">Vul gewicht en afmetingen in. Daarna kun je het verzendlabel printen.</p>
                </div>
                <a href="{{ route('packages.registration.create', $package['id']) }}" class="btn btn-orange">
                    <x-icon name="clipboard-check" />
                    Aanmelden
                </a>
            </div>
        @endif

        <div class="card">
            <x-package-progress :step="$package['step']" />
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
            <div class="grid h-fit gap-6">
                <div class="card">
                    <h2 class="mb-4 font-semibold">Bezorging</h2>
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <x-detail label="Ontvanger" :value="$package['receiver_name']" />
                        <x-detail label="Adres">{{ $package['address'] }}<br>{{ $package['postal_code'] }} {{ $package['city'] }}</x-detail>
                        <x-detail :label="$package['delivered_at'] ? 'Bezorgd op' : 'Gewenste bezorgdatum'" :value="$package['delivered_at'] ?? $package['desired_delivery_date']" />
                        <x-detail label="Tijdvak" :value="Format::timeSlot($package['time_slot'])" />
                        @if ($package['delivered_to'])
                            <x-detail label="Afgeleverd bij" :value="Format::deliveredTo($package['delivered_to'])" />
                        @endif
                    </dl>
                </div>

                <div class="card">
                    <h2 class="mb-4 font-semibold">Pakket</h2>
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <x-detail label="Pakketnummer" :value="$package['package_number']" />
                        @if ($package['description'])
                            <x-detail label="Inhoud" :value="$package['description']" />
                        @endif
                        <x-detail label="Gewicht" :value="$package['weight_kg'] ? $package['weight_kg'].' kg' : 'Nog niet aangemeld'" />
                        <x-detail label="Afmetingen" :value="$package['dimensions']" />
                        <x-detail label="Prijs" :value="$package['price'] ? Format::price($package['price']) : null" />
                        <x-detail label="Rayon" :value="$package['province']" />
                    </dl>
                </div>

                @if (count($package['deviations']) > 0)
                    <div class="card">
                        <h2 class="mb-4 font-semibold">Meldingen</h2>
                        <x-deviation-list :deviations="$package['deviations']" />
                    </div>
                @endif

                <div class="card">
                    <h2 class="mb-4 font-semibold">Statusgeschiedenis</h2>
                    <x-status-timeline :logs="$package['logs']" />
                </div>
            </div>

            <aside class="card h-fit space-y-3 lg:sticky lg:top-4">
                <h2 class="font-semibold">Acties</h2>

                @if ($can['advance'] && $package['next_phase'])
                    <form method="POST" action="{{ route('packages.advance', $package['id']) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary h-auto w-full justify-start py-3 text-left whitespace-normal">
                            <x-icon name="arrow-right" />
                            {{ $package['next_phase'] }}
                        </button>
                    </form>
                @endif

                @if ($can['printLabel'])
                    <a href="{{ route('packages.label', $package['id']) }}" target="_blank" rel="noreferrer" class="btn btn-outline w-full justify-start">
                        <x-icon name="printer" />
                        Verzendlabel printen
                    </a>
                    <a href="{{ route('packages.packing-slip', $package['id']) }}" class="btn btn-outline w-full justify-start">
                        <x-icon name="file-down" />
                        Pakbon voor in het pakket
                    </a>
                    <a href="{{ route('retours.slip', $package['id']) }}" class="btn btn-outline w-full justify-start">
                        <x-icon name="file-down" />
                        Retourbon voor in het pakket
                    </a>
                @endif

                @if ($can['update'])
                    <a href="{{ route('packages.edit', $package['id']) }}" class="btn btn-outline w-full justify-start">
                        <x-icon name="pencil" />
                        Gegevens wijzigen
                    </a>
                @endif

                @if ($can['delete'])
                    <form method="POST" action="{{ route('packages.destroy', $package['id']) }}"
                        data-confirm="Zending annuleren? De zending naar {{ $package['receiver_name'] }} wordt verwijderd. Dit kan niet ongedaan worden gemaakt.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline w-full justify-start text-red-600 hover:text-red-700">
                            <x-icon name="trash-2" />
                            Zending annuleren
                        </button>
                    </form>
                @endif

                @if ($package['retour'])
                    <div class="rounded-lg bg-muted p-3 text-sm">
                        <p class="font-medium">Retour</p>
                        <p class="text-muted-foreground">{{ $package['retour']['stage'] }}</p>
                    </div>
                @endif

                <a href="{{ route('packages.index') }}" class="btn btn-ghost w-full">Terug naar overzicht</a>
            </aside>
        </div>
    </div>
</x-layouts.site>
