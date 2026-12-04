@props(['role' => 'ontvanger'])
{{-- De vier snelle acties, in dezelfde stijl als op de publieke homepagina. --}}
@php
    $actions = $role === 'verzender' ? [
        ['icon' => 'clipboard-check', 'title' => 'Pakket aanmelden', 'text' => 'Meld een pakket aan en print het verzendlabel met QR-code.', 'url' => route('packages.create')],
        ['icon' => 'shopping-bag', 'title' => 'Bestellingen', 'text' => 'Bekijk je zendingen en meld nieuwe bestellingen aan.', 'url' => route('packages.index')],
        ['icon' => 'package-search', 'title' => 'Pakket volgen', 'text' => 'Zie waar een pakket is, van aangemeld tot afgeleverd.', 'url' => route('volgen')],
        ['icon' => 'euro', 'title' => 'Tarieven', 'text' => 'Wat kost een pakket per gewicht en afmeting?', 'url' => route('rates.index')],
    ] : [
        ['icon' => 'shopping-bag', 'title' => 'Bestellen', 'text' => 'Bestel bij een webwinkel en ontvang een track & trace-code.', 'url' => route('orders.create')],
        ['icon' => 'package-search', 'title' => 'Pakket volgen', 'text' => 'Zie direct waar je pakket is en wanneer het bezorgd wordt.', 'url' => route('volgen')],
        ['icon' => 'rotate-ccw', 'title' => 'Retourneren', 'text' => 'Stuur een pakket binnen 30 dagen terug naar de webwinkel.', 'url' => route('retours.index')],
        ['icon' => 'map-pin', 'title' => 'Ophaalpunt vinden', 'text' => 'Niet thuis? Haal je pakket op bij een punt in de buurt.', 'url' => route('pickup-points.index')],
    ];
@endphp
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($actions as $action)
        <a href="{{ $action['url'] }}" class="group rounded-2xl border bg-card p-6 text-card-foreground shadow-lg shadow-slate-900/5 transition hover:-translate-y-1 hover:border-orange-300">
            <span class="flex size-12 items-center justify-center rounded-xl bg-orange-50 text-orange-500 transition group-hover:bg-orange-500 group-hover:text-white dark:bg-orange-500/10">
                <x-icon :name="$action['icon']" class="size-6" />
            </span>
            <h3 class="mt-4 font-bold">{{ $action['title'] }}</h3>
            <p class="mt-1 text-sm text-muted-foreground">{{ $action['text'] }}</p>
            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-orange-600">
                Ga verder
                <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" />
            </span>
        </a>
    @endforeach
</div>
