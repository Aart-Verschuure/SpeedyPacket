<x-layouts.auth title="Bevestig wachtwoord" description="Dit is een beveiligd deel van de applicatie. Bevestig je wachtwoord om verder te gaan.">
    <div>
        <x-passkey-verify :options="route('passkey.confirm-options')" :submit="route('passkey.confirm')" label="Bevestigen met passkey" separator="Of bevestig met je wachtwoord" />

        <form method="POST" action="{{ route('password.confirm.store') }}">
            @csrf
            <div class="space-y-6">
                <div class="grid gap-2">
                    <label for="password" class="label">Wachtwoord</label>
                    <x-password-input id="password" placeholder="Wachtwoord" autocomplete="current-password" autofocus />
                    <x-input-error for="password" />
                </div>
                <button type="submit" class="btn btn-primary w-full" data-test="confirm-password-button">Bevestig wachtwoord</button>
            </div>
        </form>
    </div>
</x-layouts.auth>
