@props(['id', 'name' => null])
{{-- Wachtwoordveld met een oogje om het wachtwoord te tonen (zie ui.js). --}}
<div class="relative">
    <input type="password" id="{{ $id }}" name="{{ $name ?? $id }}" {{ $attributes->merge(['class' => 'input pr-10']) }}>
    <button type="button" data-password-toggle tabindex="-1" aria-label="Wachtwoord tonen" class="absolute inset-y-0 right-0 flex items-center rounded-r-md px-3 text-muted-foreground hover:text-foreground">
        <x-icon name="eye" data-eye />
        <x-icon name="eye-off" class="hidden size-4" data-eye-off />
    </button>
</div>
