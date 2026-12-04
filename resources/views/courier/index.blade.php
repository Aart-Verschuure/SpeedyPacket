{{--
    Mijn rit: de lijst van de koerier, gemaakt voor een telefoonscherm.
    Grote knoppen, één kolom en de belangrijkste informatie bovenaan.
--}}
<x-layouts.site title="Mijn rit" :breadcrumbs="[['title' => 'Mijn rit', 'url' => route('courier.index')]]">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 p-2 sm:p-4">
        <a href="{{ route('courier.scan') }}" class="btn btn-lg btn-primary h-14 text-base">
            <x-icon name="scan-line" class="size-5" />
            Pakket scannen bij aflevering
        </a>

        <section>
            <h2 class="mb-2 text-lg font-bold">Te bezorgen ({{ count($toDeliver) }})</h2>
            @if (count($toDeliver) === 0)
                <p class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">Geen pakketten om te bezorgen.</p>
            @else
                <x-courier.stop-list :stops="$toDeliver" />
            @endif
            <p class="mt-2 text-xs text-muted-foreground">Gesorteerd op postcode. Je bepaalt zelf je route.</p>
        </section>

        @if (count($toCollectionPoint) > 0)
            <section>
                <h2 class="mb-2 flex items-center gap-2 text-lg font-bold">
                    <x-icon name="warehouse" class="size-5" />
                    Naar lokaal verzamelpunt ({{ count($toCollectionPoint) }})
                </h2>
                <x-courier.stop-list :stops="$toCollectionPoint" />
            </section>
        @endif
    </div>
</x-layouts.site>
