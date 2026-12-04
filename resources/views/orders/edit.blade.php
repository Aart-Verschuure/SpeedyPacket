{{-- Ontvanger: adres of bezorgdatum wijzigen. --}}
<x-layouts.site title="Bezorging wijzigen"
    :breadcrumbs="[['title' => 'Mijn bestellingen', 'url' => route('orders.index')], ['title' => $package['tracking_code'], 'url' => route('orders.show', $package['id'])], ['title' => 'Wijzigen', 'url' => route('orders.edit', $package['id'])]]">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Bezorging wijzigen</h1>
            <p class="font-mono text-sm text-muted-foreground">{{ $package['tracking_code'] }}</p>
        </div>

        <form method="POST" action="{{ route('orders.update', $package['id']) }}" class="grid gap-6">
            @csrf
            @method('PUT')
            <x-delivery-fields :defaults="$package" :lock-address="! $canChangeAddress" receiver-title="Bezorgadres" />
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">Opslaan</button>
                <a href="{{ route('orders.show', $package['id']) }}" class="btn btn-ghost">Annuleren</a>
            </div>
        </form>
    </div>
</x-layouts.site>
