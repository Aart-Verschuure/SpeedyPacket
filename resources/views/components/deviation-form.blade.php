@props(['packageId', 'types'])
{{-- Formulier om een afwijking vast te leggen (koerier en distributiecentrum). --}}
<form method="POST" action="{{ route('deviations.store', $packageId) }}" class="grid gap-3">
    @csrf
    <div class="grid gap-2">
        <label for="type" class="label">Wat is er aan de hand?</label>
        <select id="type" name="type" required class="select">
            <option value="" disabled @selected(! old('type'))>Kies een afwijking</option>
            @foreach ($types as $value => $label)
                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error for="type" />
    </div>
    <div class="grid gap-2">
        <label for="notes" class="label">Toelichting (optioneel)</label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="rounded-md border bg-background px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        <x-input-error for="notes" />
    </div>
    <button type="submit" class="btn btn-outline justify-start">
        <x-icon name="triangle-alert" />
        Afwijking vastleggen
    </button>
</form>
