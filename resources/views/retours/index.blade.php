{{-- Ontvanger: bezorgde pakketten retourneren. --}}
@use('App\Support\Format')
@php
    $steps = [
        "Meld de retour aan, binnen {$retourDays} dagen na bezorging.",
        'Betaal de retourkosten en print de retourbon (PDF).',
        'Breng het pakket naar het distributiecentrum. Wij sturen het terug naar de webwinkel.',
    ];
@endphp
<x-layouts.site title="Retourneren" :breadcrumbs="[['title' => 'Retourneren', 'url' => route('retours.index')]]">
    <div class="flex flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Retourneren</h1>
            <p class="text-sm text-muted-foreground">Stuur een bezorgd pakket eenvoudig terug. Jij betaalt de retourkosten.</p>
        </div>

        <ol class="grid gap-3 sm:grid-cols-3">
            @foreach ($steps as $step)
                <li class="flex gap-3 rounded-xl bg-muted/60 p-4 text-sm">
                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-orange-500 text-xs font-bold text-white">{{ $loop->iteration }}</span>
                    {{ $step }}
                </li>
            @endforeach
        </ol>

        @if (count($packages) === 0)
            <div class="rounded-xl border border-dashed p-10 text-center">
                <x-icon name="package-open" class="mx-auto size-10 text-muted-foreground" />
                <p class="mt-3 font-medium">Je hebt nog geen bezorgde pakketten</p>
            </div>
        @else
            <ul class="divide-y rounded-xl border">
                @foreach ($packages as $p)
                    <li class="flex flex-wrap items-center justify-between gap-4 p-4">
                        <div>
                            <a href="{{ route('orders.show', $p['id']) }}" class="font-medium hover:underline">{{ $p['description'] ?? 'Pakket' }}</a>
                            <p class="text-sm text-muted-foreground">{{ $p['sender'] }} · <span class="font-mono">{{ $p['tracking_code'] }}</span> · bezorgd {{ $p['delivered_at'] }}</p>
                            @if ($p['retour'])
                                <p class="text-sm">Retour: {{ $p['retour']['stage'] }}</p>
                            @elseif ($p['can_request'])
                                <p class="text-xs text-muted-foreground">Retourneren kan tot en met {{ $p['retour_deadline'] }}</p>
                            @else
                                <p class="text-xs text-muted-foreground">De retourtermijn is verlopen.</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @if ($p['can_request'])
                                <form method="POST" action="{{ route('retours.store', $p['id']) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline">
                                        <x-icon name="rotate-ccw" />
                                        Retour aanmelden @if ($p['price']) ({{ Format::price($p['price']) }}) @endif
                                    </button>
                                </form>
                            @endif
                            @if ($p['retour'] && ! $p['retour']['is_paid'])
                                <form method="POST" action="{{ route('retours.pay', $p['id']) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-orange">
                                        <x-icon name="credit-card" />
                                        Betalen @if ($p['retour']['cost']) ({{ Format::price($p['retour']['cost']) }}) @endif
                                    </button>
                                </form>
                            @endif
                            @if ($p['retour'])
                                <a href="{{ route('retours.slip', $p['id']) }}" class="btn btn-outline">
                                    <x-icon name="file-down" />
                                    Retourbon
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.site>
