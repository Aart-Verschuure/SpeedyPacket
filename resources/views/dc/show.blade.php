{{-- Distributiecentrum: alle informatie over één pakket, met de acties die nu mogelijk zijn. --}}
@use('App\Support\Format')
<x-layouts.site :title="'Pakket '.$package['tracking_code']" :breadcrumbs="[['title' => 'Distributiecentrum', 'url' => route('dc.index')], ['title' => $package['tracking_code'], 'url' => route('dc.packages.show', $package['id'])]]">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm text-muted-foreground">{{ $package['package_number'] }}</p>
                <h1 class="font-mono text-2xl font-bold">{{ $package['tracking_code'] }}</h1>
            </div>
            <x-status-badge :status="$package['status']" :color="$package['status_color']" />
        </div>

        {{-- De opslaglocatie groot in beeld, zodat de medewerker meteen weet waar het pakket heen moet. --}}
        <div class="flex items-center gap-4 rounded-xl border-2 border-[#3753a2] bg-[#3753a2]/5 p-5">
            <x-icon name="map-pin" class="size-8 shrink-0 text-[#3753a2]" />
            <div>
                <p class="text-xs text-muted-foreground uppercase">Opslaglocatie</p>
                <p class="text-xl font-bold">{{ $package['location'] ?? "Nog geen plek ({$package['province']})" }}</p>
                <p class="text-sm text-muted-foreground">Huidige fase: {{ $package['phase'] }}</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
            <div class="grid h-fit gap-6">
                <section class="card">
                    <h2 class="mb-4 font-semibold">Ontvanger</h2>
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <x-detail label="Naam" :value="$package['receiver']['name']" />
                        <x-detail label="Adres" :value="$package['receiver']['address']" />
                        <x-detail label="E-mail" :value="$package['receiver']['email']" />
                        <x-detail label="Telefoon" :value="$package['receiver']['phone']" />
                        <x-detail label="Bezorgdatum" :value="$package['desired_delivery_date'].', '.Format::timeSlot($package['time_slot'])" />
                        <x-detail label="Rayon" :value="$package['province']" />
                    </dl>
                </section>

                <section class="card">
                    <h2 class="mb-4 font-semibold">Pakket</h2>
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <x-detail label="Verzender" :value="$package['sender']['name']" />
                        <x-detail label="Inhoud" :value="$package['description']" />
                        <x-detail label="Gewicht" :value="$package['weight_kg'] ? $package['weight_kg'].' kg' : null" />
                        <x-detail label="Afmetingen" :value="$package['dimensions']" />
                        <x-detail label="Koerier" :value="$package['courier']" />
                        @if ($package['delivered_at'])
                            <x-detail label="Afgeleverd" :value="$package['delivered_at'].' · '.Format::deliveredTo($package['delivered_to'], $package['delivered_note'])" />
                        @endif
                        @if ($package['invoiced_at'])
                            <x-detail label="Gefactureerd" :value="$package['invoiced_at']" />
                        @endif
                    </dl>
                </section>

                @if (count($package['deviations']) > 0)
                    <section class="card">
                        <h2 class="mb-4 font-semibold">Afwijkingen</h2>
                        <x-deviation-list :deviations="$package['deviations']" />
                    </section>
                @endif

                <section class="card">
                    <h2 class="mb-4 font-semibold">Statusgeschiedenis</h2>
                    <ol class="space-y-3 text-sm">
                        @foreach ($package['logs'] as $log)
                            <li class="flex flex-wrap justify-between gap-2 border-b pb-2 last:border-0">
                                <span class="font-medium">{{ $log['phase'] }}</span>
                                <span class="text-muted-foreground">{{ $log['date'] }} · {{ $log['source'] === 'system' ? 'automatisch' : $log['by'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>

            <aside class="grid h-fit gap-4 lg:sticky lg:top-4">
                <section class="card grid gap-3">
                    <h2 class="font-semibold">Volgende stap</h2>

                    @if ($nextStep)
                        <form method="POST" action="{{ route('dc.packages.advance', $package['id']) }}">
                            @csrf
                            <button type="submit" class="btn btn-lg btn-primary h-auto w-full justify-start py-3 text-left whitespace-normal">
                                <x-icon name="arrow-right" />
                                {{ $nextStep }}
                            </button>
                            <x-input-error for="status" />
                        </form>
                    @endif

                    @if ($checkoutStep)
                        <form method="POST" action="{{ route('dc.packages.checkout', $package['id']) }}" class="grid gap-2">
                            @csrf
                            <label for="courier_id" class="label">Uitschrijven: meegeven aan koerier</label>
                            <select id="courier_id" name="courier_id" required class="select">
                                <option value="" disabled @selected(! old('courier_id'))>Kies een koerier</option>
                                @foreach ($couriers as $c)
                                    <option value="{{ $c['id'] }}" @selected(old('courier_id') == $c['id'])>{{ $c['name'] }}{{ $c['center'] ? " ({$c['center']})" : '' }}</option>
                                @endforeach
                            </select>
                            @if (count($couriers) === 0)
                                <p class="text-sm text-amber-700 dark:text-amber-400">Er zijn nog geen koeriers. De beheerder kan die aanmaken bij Gebruikers.</p>
                            @endif
                            <x-input-error for="courier_id" />
                            <button type="submit" class="btn h-auto justify-start bg-primary py-3 text-left whitespace-normal text-primary-foreground hover:bg-primary/90">
                                <x-icon name="truck" />
                                {{ $checkoutStep }}
                            </button>
                        </form>
                    @endif

                    @if (! $nextStep && ! $checkoutStep)
                        <p class="text-sm text-muted-foreground">
                            @if ($package['step'] < 5)
                                Het pakket is nog niet binnen. Scan het bij binnenkomst.
                            @elseif ($package['step'] === 9)
                                Onderweg naar het verzamelpunt. Scan het pakket bij aankomst.
                            @elseif (in_array($package['step'], [8, 12]))
                                Klaargezet. Een magazijnmedewerker schrijft het pakket uit aan de koerier.
                            @else
                                Er is nu niets te doen in het distributiecentrum.
                            @endif
                        </p>
                    @endif
                </section>

                @if ($package['retour'])
                    <section class="card grid gap-3">
                        <h2 class="flex items-center gap-2 font-semibold"><x-icon name="rotate-ccw" />Retour</h2>
                        <p class="text-sm">{{ $package['retour']['stage'] }}</p>
                        @if (! $package['retour']['received'])
                            <form method="POST" action="{{ route('dc.packages.retour.receive', $package['id']) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline w-full justify-start"><x-icon name="package-check" />Retourpakket ontvangen</button>
                            </form>
                        @elseif (! $package['retour']['returned'])
                            <form method="POST" action="{{ route('dc.packages.retour.return', $package['id']) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline w-full justify-start"><x-icon name="truck" />Terugsturen naar verzender</button>
                            </form>
                        @endif
                    </section>
                @endif

                <section class="card">
                    <h2 class="mb-3 font-semibold">Afwijking melden</h2>
                    <x-deviation-form :package-id="$package['id']" :types="$deviationTypes" />
                </section>

                <a href="{{ route('dc.index') }}" class="btn btn-ghost">Terug naar overzicht</a>
            </aside>
        </div>
    </div>
</x-layouts.site>
