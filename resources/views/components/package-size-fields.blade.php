@props(['size' => []])
{{-- Gewicht en afmetingen van een pakket. De prijs wordt direct berekend (zie price-calculator.js). --}}
<section class="grid gap-4">
    <h2 class="font-semibold">Pakket</h2>

    <div class="grid gap-2 sm:max-w-xs">
        <label for="weight_kg" class="label">Gewicht (kg)</label>
        <input id="weight_kg" name="weight_kg" type="number" step="0.1" min="0.1" max="23" placeholder="2,5" value="{{ old('weight_kg', $size['weight_kg'] ?? '') }}" required class="input">
        <x-input-error for="weight_kg" />
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        @foreach (['length_cm' => 'Lengte (cm)', 'width_cm' => 'Breedte (cm)', 'height_cm' => 'Hoogte (cm)'] as $field => $label)
            <div class="grid gap-2">
                <label for="{{ $field }}" class="label">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="number" min="1" max="175" value="{{ old($field, $size[$field] ?? '') }}" required class="input">
                <x-input-error :for="$field" />
            </div>
        @endforeach
    </div>
</section>
