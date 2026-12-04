{{--
    Overzicht voor de coördinator: hoeveel medewerkers en koeriers elk
    distributiecentrum heeft. Alleen bekijken; de beheerder past dit aan.
--}}
@php
    $centers = collect($centers);
    $cards = [
        ['label' => 'Distributiecentra', 'value' => $centers->count(), 'icon' => 'warehouse'],
        ['label' => 'Magazijnmedewerkers', 'value' => $centers->sum(fn ($c) => count($c['warehouse'])), 'icon' => 'package-open'],
        ['label' => 'Koeriers', 'value' => $centers->sum(fn ($c) => count($c['couriers'])), 'icon' => 'truck'],
    ];
@endphp
<x-layouts.site title="Medewerkers per distributiecentrum" :breadcrumbs="[['title' => 'Distributiecentrum', 'url' => route('dc.index')], ['title' => 'Medewerkers', 'url' => route('dc.staff.index')]]">
    <div class="flex flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Medewerkers per distributiecentrum</h1>
            <p class="text-sm text-muted-foreground">Hoeveel magazijnmedewerkers en koeriers er bij elk centrum werken. Klik op een centrum om te zien wie. Moet er iets veranderen? Vraag het de beheerder.</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            @foreach ($cards as $card)
                <div class="flex items-center gap-4 rounded-xl border p-4">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-[#3753a2]/10 text-[#3753a2] dark:text-blue-300"><x-icon :name="$card['icon']" class="size-5" /></span>
                    <div>
                        <p class="text-2xl font-bold">{{ $card['value'] }}</p>
                        <p class="text-sm text-muted-foreground">{{ $card['label'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-xl border">
            <div class="hidden grid-cols-[1fr_9rem_9rem_2rem] gap-2 border-b bg-muted/50 p-3 text-sm font-medium text-muted-foreground sm:grid">
                <span>Distributiecentrum</span>
                <span class="text-center">Magazijn</span>
                <span class="text-center">Koeriers</span>
                <span></span>
            </div>
            <div class="divide-y">
                @foreach ($centers as $center)
                    <details class="group">
                        <summary class="grid cursor-pointer list-none grid-cols-[1fr_auto_auto_2rem] items-center gap-2 p-3 hover:bg-muted/50 sm:grid-cols-[1fr_9rem_9rem_2rem] [&::-webkit-details-marker]:hidden">
                            <span>
                                <span class="font-medium">{{ $center['name'] }}</span>
                                <span class="block text-sm text-muted-foreground">{{ $center['province'] }}</span>
                            </span>
                            <span class="text-center" title="Magazijnmedewerkers"><x-dc.count :value="count($center['warehouse'])" /></span>
                            <span class="text-center" title="Koeriers"><x-dc.count :value="count($center['couriers'])" /></span>
                            <x-icon name="chevron-down" class="size-4 text-muted-foreground transition-transform group-open:rotate-180" />
                        </summary>
                        <div class="grid gap-4 bg-muted/30 p-4 sm:grid-cols-3">
                            <x-dc.people-list title="Magazijnmedewerkers" :people="$center['warehouse']" />
                            <x-dc.people-list title="Koeriers" :people="$center['couriers']" />
                            <x-dc.people-list title="Coördinatoren" :people="$center['coordinators']" />
                            <a href="{{ route('dc.centers.show', $center['id']) }}" class="flex items-center gap-1 text-sm font-medium text-[#3753a2] hover:underline sm:col-span-3">
                                <x-icon name="warehouse" class="size-4" />
                                Naar de pakketten van {{ $center['name'] }}
                            </a>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.site>
