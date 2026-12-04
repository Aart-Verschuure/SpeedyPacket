@props([
    'defaults' => [],            // waarden die al ingevuld staan
    'lockAddress' => false,      // adres alleen tonen (pakket heeft het DC al verlaten)
    'receiverTitle' => 'Ontvanger',
])
{{-- De velden voor de ontvanger en de bezorging. Gebruikt bij versturen, bestellen en wijzigen. --}}
@php
    $tomorrow = now()->addDay()->format('Y-m-d');
    $timeSlots = \App\Support\Format::TIME_SLOTS;
    $value = fn (string $field) => old($field, $defaults[$field] ?? '');
@endphp
<div class="grid gap-6">
    <section class="grid gap-4">
        <h2 class="font-semibold">{{ $receiverTitle }}</h2>
        @if ($lockAddress)
            <p class="rounded-lg bg-muted p-3 text-sm">Het pakket heeft het distributiecentrum al verlaten. Het adres kan niet meer worden gewijzigd.</p>
        @endif

        <div class="grid gap-2">
            <label for="receiver_name" class="label">Naam ontvanger</label>
            <input id="receiver_name" name="receiver_name" value="{{ $value('receiver_name') }}" @readonly($lockAddress) autocomplete="off" placeholder="Voor- en achternaam" required class="input">
            <x-input-error for="receiver_name" />
        </div>

        <div class="grid gap-4 sm:grid-cols-[1fr_8rem]">
            <div class="grid gap-2">
                <label for="delivery_street" class="label">Straat</label>
                <input id="delivery_street" name="delivery_street" value="{{ $value('delivery_street') }}" @readonly($lockAddress) placeholder="Kerkstraat" required class="input">
                <x-input-error for="delivery_street" />
            </div>
            <div class="grid gap-2">
                <label for="delivery_house_number" class="label">Huisnummer</label>
                <input id="delivery_house_number" name="delivery_house_number" value="{{ $value('delivery_house_number') }}" @readonly($lockAddress) placeholder="12a" required class="input">
                <x-input-error for="delivery_house_number" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-[10rem_1fr]">
            <div class="grid gap-2">
                <label for="delivery_postal_code" class="label">Postcode</label>
                <input id="delivery_postal_code" name="delivery_postal_code" value="{{ $value('delivery_postal_code') }}" @readonly($lockAddress) placeholder="1234 AB" required class="input">
                <x-input-error for="delivery_postal_code" />
            </div>
            <div class="grid gap-2">
                <label for="delivery_city" class="label">Plaats</label>
                <input id="delivery_city" name="delivery_city" value="{{ $value('delivery_city') }}" @readonly($lockAddress) placeholder="Amsterdam" required class="input">
                <x-input-error for="delivery_city" />
            </div>
        </div>
    </section>

    <section class="grid gap-4">
        <h2 class="font-semibold">Bezorging</h2>

        <div class="grid gap-2 sm:max-w-xs">
            <label for="desired_delivery_date" class="label">Gewenste bezorgdatum</label>
            <input id="desired_delivery_date" name="desired_delivery_date" type="date" min="{{ $tomorrow }}" value="{{ old('desired_delivery_date', $defaults['desired_delivery_date'] ?? $tomorrow) }}" required class="input">
            <x-input-error for="desired_delivery_date" />
        </div>

        <fieldset class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">Tijdvak</legend>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach ($timeSlots as $slot => $label)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border p-3 text-sm has-checked:border-[#3753a2] has-checked:bg-[#3753a2]/5">
                        <input type="radio" name="time_slot" value="{{ $slot }}" @checked(old('time_slot', $defaults['time_slot'] ?? 'afternoon') === $slot) class="accent-[#3753a2]">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <x-input-error for="time_slot" />
        </fieldset>
    </section>
</div>
