{{-- Ontvanger: één bestelling met de track & trace. --}}
@use('App\Support\Format')
<x-layouts.site :title="'Bestelling '.$package['tracking_code']"
    :breadcrumbs="[['title' => 'Mijn bestellingen', 'url' => route('orders.index')], ['title' => $package['tracking_code'], 'url' => route('orders.show', $package['id'])]]">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm text-muted-foreground">{{ $package['description'] ?? 'Pakket' }} · {{ $package['sender'] }}</p>
                <h1 class="font-mono text-2xl font-bold">{{ $package['tracking_code'] }}</h1>
            </div>
            <x-status-badge :status="$package['status']" :color="$package['status_color']" />
        </div>

        <div class="card">
            <x-package-progress :step="$package['step']" />
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
            <div class="grid h-fit gap-6">
                <section class="card">
                    <h2 class="mb-4 font-semibold">Bezorging</h2>
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <x-detail label="Naam" :value="$package['receiver_name']" />
                        <x-detail label="Adres" :value="$package['address']" />
                        <x-detail :label="$package['delivered_at'] ? 'Bezorgd op' : 'Gewenste bezorgdatum'" :value="$package['delivered_at'] ?? $package['desired_delivery_date']" />
                        <x-detail label="Tijdvak" :value="Format::timeSlot($package['time_slot'])" />
                        @if ($package['delivered_to'])
                            <x-detail label="Afgeleverd bij" :value="Format::deliveredTo($package['delivered_to'], $package['delivered_note'])" />
                        @endif
                    </dl>
                </section>

                @if (count($package['deviations']) > 0)
                    <section class="card">
                        <h2 class="mb-4 font-semibold">Meldingen</h2>
                        <x-deviation-list :deviations="$package['deviations']" />
                    </section>
                @endif

                <section class="card">
                    <h2 class="mb-4 font-semibold">Track &amp; trace</h2>
                    <x-status-timeline :logs="$package['logs']" />
                </section>
            </div>

            <aside class="card h-fit space-y-3 lg:sticky lg:top-4">
                <h2 class="font-semibold">Acties</h2>

                @if ($can['changeDelivery'])
                    <a href="{{ route('orders.edit', $package['id']) }}" class="btn btn-outline w-full justify-start">
                        <x-icon name="pencil" />
                        {{ $can['changeAddress'] ? 'Adres of bezorgdatum wijzigen' : 'Bezorgdatum wijzigen' }}
                    </a>
                @endif

                @if ($can['requestRetour'])
                    <form method="POST" action="{{ route('retours.store', $package['id']) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline w-full justify-start">
                            <x-icon name="rotate-ccw" />
                            Retour aanmelden @if ($package['price']) ({{ Format::price($package['price']) }}) @endif
                        </button>
                    </form>
                    @if ($package['retour_deadline'])
                        <p class="text-xs text-muted-foreground">Retourneren kan tot en met {{ $package['retour_deadline'] }}.</p>
                    @endif
                @endif

                @if ($package['retour'])
                    <div class="grid gap-2 rounded-lg bg-muted p-3 text-sm">
                        <p class="font-medium">Retour</p>
                        <p class="text-muted-foreground">
                            {{ $package['retour']['stage'] }}
                            @if ($package['retour']['cost']) · {{ Format::price($package['retour']['cost']) }} @endif
                        </p>
                        @if (! $package['retour']['is_paid'])
                            <form method="POST" action="{{ route('retours.pay', $package['id']) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-orange w-full">
                                    <x-icon name="credit-card" />
                                    Retourkosten betalen
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                @if ($package['delivered_at'])
                    <a href="{{ route('retours.slip', $package['id']) }}" class="btn btn-outline w-full justify-start">
                        <x-icon name="file-down" />
                        Retourbon (PDF)
                    </a>
                @endif

                <a href="{{ route('orders.index') }}" class="btn btn-ghost w-full">Terug naar overzicht</a>
            </aside>
        </div>
    </div>
</x-layouts.site>
