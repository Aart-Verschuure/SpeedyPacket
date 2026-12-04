{{-- Inloggen met gebruikersnaam en wachtwoord, of met een passkey. --}}
<x-layouts.auth title="Welkom terug" description="Log in met je gebruikersnaam en wachtwoord">
    <div>
        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <label for="username" class="label">Gebruikersnaam</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus tabindex="1" autocomplete="username" autocapitalize="none" placeholder="jouwgebruikersnaam" class="input">
                    <x-input-error for="username" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center">
                        <label for="password" class="label">Wachtwoord</label>
                        @if ($canResetPassword)
                            <x-text-link href="{{ route('password.request') }}" class="ml-auto text-sm" tabindex="5">Wachtwoord vergeten?</x-text-link>
                        @endif
                    </div>
                    <x-password-input id="password" required tabindex="2" autocomplete="current-password" placeholder="Wachtwoord" />
                    <x-input-error for="password" />
                </div>

                <label class="flex items-center gap-3 text-sm font-medium">
                    <input type="checkbox" id="remember" name="remember" tabindex="3" class="size-4 accent-[#3753a2]">
                    Onthoud mij
                </label>

                <button type="submit" class="btn btn-primary mt-4 w-full" tabindex="4" data-test="login-button">Inloggen</button>
                <a href="{{ route('home') }}" class="btn btn-outline w-full" tabindex="6">Annuleren</a>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Nog geen account? <x-text-link href="{{ route('register') }}" tabindex="5">Account aanmaken</x-text-link>
            </div>
        </form>

        <x-status-message :status="$status" />
    </div>
</x-layouts.auth>
