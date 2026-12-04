<x-layouts.auth title="Wachtwoord vergeten" description="Vul je e-mailadres in om een herstellink te ontvangen">
    <x-status-message :status="$status" />

    <div class="space-y-6">
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="grid gap-2">
                <label for="email" class="label">E-mailadres</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="off" autofocus placeholder="naam@voorbeeld.nl" class="input">
                <x-input-error for="email" />
            </div>

            <div class="my-6 flex items-center justify-start">
                <button type="submit" class="btn btn-primary w-full" data-test="email-password-reset-link-button">Stuur een link om je wachtwoord te herstellen</button>
            </div>
        </form>

        <div class="space-x-1 text-center text-sm text-muted-foreground">
            <span>Of ga terug naar</span>
            <x-text-link href="{{ route('login') }}">inloggen</x-text-link>
        </div>
    </div>
</x-layouts.auth>
