@props([
    'options' => route('passkey.login-options'),
    'submit' => route('passkey.login'),
    'label' => 'Inloggen met een passkey',
    'separator' => 'Of log in met je gebruikersnaam',
])
{{-- Knop "Inloggen met een passkey". passkeys.js toont hem alleen als de browser passkeys kent. --}}
<div class="hidden" data-passkey="verify" data-options="{{ $options }}" data-submit="{{ $submit }}">
    <div class="grid gap-2">
        <button type="button" class="btn btn-outline w-full" data-passkey-button>
            <x-icon name="key-round" />
            <span data-passkey-label>{{ $label }}</span>
        </button>
        <p class="input-error hidden text-center" data-passkey-error></p>
    </div>

    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center"><span class="w-full border-t"></span></div>
        <div class="relative flex justify-center text-xs uppercase">
            <span class="bg-background px-2 text-muted-foreground">{{ $separator }}</span>
        </div>
    </div>
</div>
