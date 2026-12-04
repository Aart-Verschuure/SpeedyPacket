{{-- Verzender: ontvanger of bezorging van een zending wijzigen. --}}
<x-layouts.site :title="'Zending '.$package['tracking_code'].' wijzigen'"
    :breadcrumbs="[['title' => 'Mijn zendingen', 'url' => route('packages.index')], ['title' => $package['tracking_code'], 'url' => route('packages.show', $package['id'])], ['title' => 'Wijzigen', 'url' => route('packages.edit', $package['id'])]]">
    <div class="mx-auto w-full max-w-3xl p-4">
        <h1 class="text-2xl font-bold">Zending wijzigen</h1>
        <p class="text-sm text-muted-foreground">
            Pas de ontvanger of de bezorging aan van zending <span class="font-mono">{{ $package['tracking_code'] }}</span>.
            Het gewicht en de afmetingen kunnen niet meer worden gewijzigd.
        </p>

        <form method="POST" action="{{ route('packages.update', $package['id']) }}" class="card mt-6 grid gap-6">
            @csrf
            @method('PUT')
            <x-delivery-fields :defaults="$package" />

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">Wijzigingen opslaan</button>
                <a href="{{ route('packages.show', $package['id']) }}" class="btn btn-outline">Annuleren</a>
            </div>
        </form>
    </div>
</x-layouts.site>
