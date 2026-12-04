{{-- Ontvanger: overzicht van de eigen bestellingen. --}}
<x-layouts.site title="Mijn bestellingen" :breadcrumbs="[['title' => 'Mijn bestellingen', 'url' => route('orders.index')]]">
    <div class="flex flex-col gap-6 p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Mijn bestellingen</h1>
                <p class="text-sm text-muted-foreground">Volg je pakketten van besteld tot bezorgd.</p>
            </div>
            <a href="{{ route('orders.create') }}" class="btn btn-primary">
                <x-icon name="shopping-bag" />
                Bestellen
            </a>
        </div>

        @if ($orders->isEmpty())
            <div class="rounded-xl border border-dashed p-10 text-center">
                <x-icon name="package" class="mx-auto size-10 text-muted-foreground" />
                <p class="mt-3 font-medium">Je hebt nog niets besteld</p>
            </div>
        @else
            <ul class="divide-y rounded-xl border">
                @foreach ($orders as $o)
                    <li>
                        <a href="{{ route('orders.show', $o['id']) }}" class="flex flex-wrap items-center gap-3 p-4 transition hover:bg-muted/50">
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">{{ $o['description'] ?? 'Pakket' }}</p>
                                <p class="text-sm text-muted-foreground">
                                    {{ $o['sender'] }} · <span class="font-mono">{{ $o['tracking_code'] }}</span> ·
                                    {{ $o['is_delivered'] ? 'bezorgd' : 'bezorging '.$o['desired_delivery_date'] }}
                                </p>
                            </div>
                            <x-status-badge :status="$o['status']" :color="$o['status_color']" />
                            <x-icon name="chevron-right" class="size-4 text-muted-foreground" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        {{ $orders->links('partials.pagination') }}
    </div>
</x-layouts.site>
