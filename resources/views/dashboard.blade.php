{{-- Dashboard van de ontvanger en de verzender. --}}
@php
    $isSender = $role === 'verzender';
    $statCards = [
        ['label' => $isSender ? 'Totaal aangemeld' : 'Totaal besteld', 'value' => $stats['total'], 'icon' => 'package'],
        ['label' => 'Onderweg', 'value' => $stats['on_the_way'], 'icon' => 'truck'],
        ['label' => 'Bezorgd', 'value' => $stats['delivered'], 'icon' => 'check-circle-2'],
    ];
@endphp
<x-layouts.site title="Dashboard" :heading="'Welkom, '.$userName" description="Wat wil je vandaag doen?" :bare="true"
    :breadcrumbs="[['title' => 'Dashboard', 'url' => route('dashboard')]]">
    <div class="flex flex-col gap-8">
        {{-- De vier snelle acties, net als op de homepagina --}}
        <x-quick-actions :role="$role" />

        @if ($isSender && $stats['to_register'] > 0)
            <a href="{{ route('packages.index') }}" class="rounded-2xl border-2 border-orange-300 bg-orange-50 p-5 font-medium dark:bg-orange-500/10">
                Je hebt {{ $stats['to_register'] }} nieuwe bestelling(en) om aan te melden →
            </a>
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($statCards as $card)
                <div class="flex items-center gap-4 rounded-2xl border bg-card p-5">
                    <span class="flex size-12 items-center justify-center rounded-xl bg-[#3753a2]/10 text-[#3753a2]">
                        <x-icon :name="$card['icon']" class="size-6" />
                    </span>
                    <div>
                        <p class="text-2xl font-bold">{{ $card['value'] }}</p>
                        <p class="text-sm text-muted-foreground">{{ $card['label'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="rounded-2xl border bg-card">
            <div class="flex items-center justify-between border-b p-5">
                <h2 class="text-lg font-bold">{{ $isSender ? 'Recente zendingen' : 'Recente bestellingen' }}</h2>
                <a href="{{ $isSender ? route('packages.index') : route('orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-orange-600 hover:underline">
                    Alles bekijken
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            @if (count($recent) === 0)
                <div class="p-10 text-center">
                    <x-icon name="package" class="mx-auto size-10 text-muted-foreground" />
                    <p class="mt-3 font-medium">{{ $isSender ? 'Je hebt nog geen pakketten aangemeld' : 'Je hebt nog niets besteld' }}</p>
                    <a href="{{ $isSender ? route('packages.create') : route('orders.create') }}" class="btn btn-primary mt-4">
                        {{ $isSender ? 'Pakket aanmelden' : 'Bestellen' }}
                    </a>
                </div>
            @else
                <ul class="divide-y">
                    @foreach ($recent as $p)
                        <li>
                            <a href="{{ $p['url'] }}" class="flex flex-wrap items-center justify-between gap-3 p-5 transition hover:bg-muted/50">
                                <div>
                                    <p class="font-medium">{{ $p['receiver_name'] }}</p>
                                    <p class="text-sm text-muted-foreground">
                                        <span class="font-mono">{{ $p['tracking_code'] }}</span>
                                        · {{ $p['city'] }} · bezorging {{ $p['desired_delivery_date'] }}
                                    </p>
                                </div>
                                <x-status-badge :status="$p['status']" :color="$p['status_color']" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-layouts.site>
