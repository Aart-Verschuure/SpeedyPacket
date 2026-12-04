{{-- Een account aanmaken als ontvanger of als verzender. --}}
@php
    $roles = [
        'ontvanger' => ['title' => 'Ik ontvang pakketten', 'text' => 'Bestellen, volgen en retourneren', 'icon' => 'package-open'],
        'verzender' => ['title' => 'Ik verstuur pakketten', 'text' => 'Voor webwinkels en bedrijven', 'icon' => 'store'],
    ];
@endphp
<x-layouts.auth title="Account aanmaken" description="Vul je gegevens in. Na het registreren stel je tweestapsverificatie in.">
    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
        @csrf
        <fieldset class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">Waarvoor gebruik je SpeedyPacket?</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($roles as $value => $role)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm has-checked:border-[#3753a2] has-checked:bg-[#3753a2]/5">
                        <input type="radio" name="role" value="{{ $value }}" @checked(old('role', 'ontvanger') === $value) class="mt-1 accent-[#3753a2]">
                        <span>
                            <span class="flex items-center gap-1.5 font-semibold"><x-icon :name="$role['icon']" />{{ $role['title'] }}</span>
                            <span class="text-muted-foreground">{{ $role['text'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <x-input-error for="role" />
        </fieldset>

        <div class="grid gap-4">
            <div class="grid gap-2">
                <label for="username" class="label">Gebruikersnaam (hiermee log je in)</label>
                <input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username" autocapitalize="none" placeholder="bijv. jandevries" class="input">
                <x-input-error for="username" />
            </div>
            <p class="-mt-2 text-xs text-muted-foreground">Let op: je gebruikersnaam kun je later niet meer veranderen.</p>

            <div class="grid gap-2">
                <label for="name" class="label">Naam (of bedrijfsnaam)</label>
                <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Voor- en achternaam" class="input">
                <x-input-error for="name" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <label for="email" class="label">E-mailadres</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="naam@voorbeeld.nl" class="input">
                    <x-input-error for="email" />
                </div>
                <div class="grid gap-2">
                    <label for="phone_number" class="label">Telefoonnummer</label>
                    <input id="phone_number" name="phone_number" type="tel" value="{{ old('phone_number') }}" required autocomplete="tel" placeholder="0612345678" class="input">
                    <x-input-error for="phone_number" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-[1fr_7rem]">
                <div class="grid gap-2">
                    <label for="street" class="label">Straat</label>
                    <input id="street" name="street" value="{{ old('street') }}" required autocomplete="address-line1" placeholder="Kerkstraat" class="input">
                    <x-input-error for="street" />
                </div>
                <div class="grid gap-2">
                    <label for="house_number" class="label">Huisnummer</label>
                    <input id="house_number" name="house_number" value="{{ old('house_number') }}" required placeholder="12a" class="input">
                    <x-input-error for="house_number" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-[9rem_1fr]">
                <div class="grid gap-2">
                    <label for="postalcode" class="label">Postcode</label>
                    <input id="postalcode" name="postalcode" value="{{ old('postalcode') }}" required autocomplete="postal-code" placeholder="1234 AB" class="input">
                    <x-input-error for="postalcode" />
                </div>
                <div class="grid gap-2">
                    <label for="city" class="label">Plaats</label>
                    <input id="city" name="city" value="{{ old('city') }}" required autocomplete="address-level2" placeholder="Gouda" class="input">
                    <x-input-error for="city" />
                </div>
            </div>

            <div class="grid gap-2">
                <label for="password" class="label">Wachtwoord</label>
                <x-password-input id="password" required autocomplete="new-password" placeholder="Wachtwoord" passwordrules="{{ $passwordRules }}" />
                <x-input-error for="password" />
            </div>

            <div class="grid gap-2">
                <label for="password_confirmation" class="label">Herhaal wachtwoord</label>
                <x-password-input id="password_confirmation" required autocomplete="new-password" placeholder="Herhaal wachtwoord" passwordrules="{{ $passwordRules }}" />
                <x-input-error for="password_confirmation" />
            </div>

            <button type="submit" class="btn btn-primary mt-2 w-full" data-test="register-user-button">Account aanmaken</button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Heb je al een account? <x-text-link href="{{ route('login') }}">Inloggen</x-text-link>
        </div>
    </form>
</x-layouts.auth>
