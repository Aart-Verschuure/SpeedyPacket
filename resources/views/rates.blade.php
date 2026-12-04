{{-- De prijstabel: wat kost een pakket per gewicht en afmeting. --}}
@use('App\Support\Format')
<x-layouts.site title="Tarieven" :breadcrumbs="[['title' => 'Tarieven', 'url' => route('rates.index')]]">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Tarieven</h1>
            <p class="text-sm text-muted-foreground">De prijs hangt af van het gewicht en de langste zijde van het pakket. Je betaalt het goedkoopste tarief waar het pakket in past.</p>
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="p-4 font-medium"><span class="flex items-center gap-2"><x-icon name="weight" />Maximaal gewicht</span></th>
                        <th class="p-4 font-medium"><span class="flex items-center gap-2"><x-icon name="ruler" />Langste zijde maximaal</span></th>
                        <th class="p-4 text-right font-medium">Prijs</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach ($rates as $rate)
                        <tr>
                            <td class="p-4">{{ (float) $rate->max_weight_kg }} kg</td>
                            <td class="p-4">{{ $rate->max_size_cm }} cm</td>
                            <td class="p-4 text-right text-lg font-bold">{{ Format::price($rate->price) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="text-sm text-muted-foreground">Retourneren kost hetzelfde als de heenzending. De ontvanger betaalt de retourkosten.</p>
    </div>
</x-layouts.site>
