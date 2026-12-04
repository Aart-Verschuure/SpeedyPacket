{{--
    Ontvanger: bestellen bij een webwinkel (verzender). Het adres staat al
    ingevuld met de gegevens van de registratie, maar kan voor deze bestelling anders.
--}}
<x-layouts.site title="Bestellen" :breadcrumbs="[['title' => 'Mijn bestellingen', 'url' => route('orders.index')], ['title' => 'Bestellen', 'url' => route('orders.create')]]">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Bestellen</h1>
            <p class="text-sm text-muted-foreground">Na het bestellen krijg je een e-mail met de track &amp; trace-code.</p>
        </div>

        <form method="POST" action="{{ route('orders.store') }}" class="grid gap-6">
            @csrf
            <section class="grid gap-4">
                <h2 class="font-semibold">Bestelling</h2>
                <div class="grid gap-2">
                    <label for="sender_id" class="label">Webwinkel</label>
                    <select id="sender_id" name="sender_id" required class="select">
                        <option value="" disabled @selected(! old('sender_id'))>Kies een webwinkel</option>
                        @foreach ($senders as $s)
                            <option value="{{ $s->id }}" @selected(old('sender_id') == $s->id)>{{ $s->name }}{{ $s->city ? " ({$s->city})" : '' }}</option>
                        @endforeach
                    </select>
                    <x-input-error for="sender_id" />
                </div>
                <div class="grid gap-2">
                    <label for="description" class="label">Wat bestel je?</label>
                    <input id="description" name="description" value="{{ old('description') }}" required maxlength="255" placeholder="Bijv. wollen trui, maat M" class="input">
                    <x-input-error for="description" />
                </div>
            </section>

            <x-delivery-fields :defaults="$defaults" receiver-title="Bezorgadres" />

            <button type="submit" class="btn btn-lg btn-primary sm:w-fit">
                <x-icon name="shopping-bag" />
                Bestellen en betalen
            </button>
        </form>
    </div>
</x-layouts.site>
