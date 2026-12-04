<x-layouts.auth title="Wachtwoord herstellen" description="Vul hieronder je nieuwe wachtwoord in">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="grid gap-6">
            <div class="grid gap-2">
                <label for="email" class="label">E-mailadres</label>
                <input id="email" type="email" name="email" autocomplete="email" value="{{ $email }}" readonly class="input mt-1">
                <x-input-error for="email" class="mt-2" />
            </div>

            <div class="grid gap-2">
                <label for="password" class="label">Wachtwoord</label>
                <x-password-input id="password" autocomplete="new-password" autofocus placeholder="Wachtwoord" passwordrules="{{ $passwordRules }}" />
                <x-input-error for="password" />
            </div>

            <div class="grid gap-2">
                <label for="password_confirmation" class="label">Bevestig wachtwoord</label>
                <x-password-input id="password_confirmation" autocomplete="new-password" placeholder="Bevestig wachtwoord" passwordrules="{{ $passwordRules }}" />
                <x-input-error for="password_confirmation" class="mt-2" />
            </div>

            <button type="submit" class="btn btn-primary mt-4 w-full" data-test="reset-password-button">Wachtwoord herstellen</button>
        </div>
    </form>
</x-layouts.auth>
