{{-- Instellingen: naam, e-mailadres, adres en telefoonnummer wijzigen; account verwijderen. --}}
@php($user = auth()->user())
<x-layouts.settings title="Profiel">
    <h1 class="sr-only">Profielinstellingen</h1>

    <div class="space-y-6">
        <x-heading :small="true" title="Profiel" description="Wijzig je naam, e-mailadres en adres" />

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
            @csrf
            @method('PATCH')
            <div class="grid gap-2">
                <label for="username" class="label">Gebruikersnaam</label>
                <input id="username" value="{{ $user->username }}" readonly disabled class="input mt-1 bg-muted">
                <p class="text-xs text-muted-foreground">Je inlognaam kan niet veranderd worden.</p>
            </div>

            <div class="grid gap-2">
                <label for="name" class="label">Naam</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name" placeholder="Voor- en achternaam" class="input mt-1">
                <x-input-error for="name" class="mt-2" />
            </div>

            <div class="grid gap-2">
                <label for="email" class="label">E-mailadres</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email" placeholder="E-mailadres" class="input mt-1">
                <x-input-error for="email" class="mt-2" />
            </div>

            <div class="grid gap-4 border-t pt-6">
                <x-heading :small="true" title="Adres" description="Je adres als afzender van pakketten (optioneel)" />

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        'street' => ['Straat', 'street-address', 'Kerkstraat'],
                        'house_number' => ['Huisnummer', 'off', '12a'],
                        'postalcode' => ['Postcode', 'postal-code', '1234 AB'],
                        'city' => ['Plaats', 'address-level2', 'Amsterdam'],
                        'phone_number' => ['Telefoonnummer', 'tel', '06 12345678'],
                    ] as $field => [$label, $autocomplete, $placeholder])
                        <div class="grid gap-2">
                            <label for="{{ $field }}" class="label">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $user->$field) }}" autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}" class="input">
                            <x-input-error :for="$field" />
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($mustVerifyEmail && $user->email_verified_at === null)
                <div>
                    <p class="-mt-4 text-sm text-muted-foreground">Je e-mailadres is nog niet bevestigd.</p>
                    <button type="submit" form="send-verification" class="text-sm underline underline-offset-4">Klik hier om de bevestigingsmail opnieuw te sturen.</button>
                    @if ($status === 'verification-link-sent')
                        <div class="mt-2 text-sm font-medium text-green-600">Er is een nieuwe bevestigingslink naar je e-mailadres gestuurd.</div>
                    @endif
                </div>
            @endif

            <div class="flex items-center gap-4">
                <button type="submit" class="btn bg-primary text-primary-foreground hover:bg-primary/90" data-test="update-profile-button">Opslaan</button>
            </div>
        </form>

        <form id="send-verification" method="POST" action="{{ route('verification.send') }}" class="hidden">@csrf</form>
    </div>

    {{-- Account verwijderen --}}
    <div class="space-y-6">
        <x-heading :small="true" title="Account verwijderen" description="Verwijder je account en al je gegevens" />
        <div class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
            <div class="space-y-0.5 text-red-600 dark:text-red-100">
                <p class="font-medium">Let op</p>
                <p class="text-sm">Dit kan niet ongedaan worden gemaakt. Weg is weg.</p>
            </div>

            <details @if ($errors->has('password')) open @endif>
                <summary class="btn btn-danger list-none" data-test="delete-user-button">Account verwijderen</summary>
                <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('DELETE')
                    <p class="text-sm">Al je gegevens worden definitief verwijderd. Vul je wachtwoord in om te bevestigen dat je je account wilt verwijderen.</p>
                    <div class="grid gap-2">
                        <label for="delete_password" class="sr-only">Wachtwoord</label>
                        <x-password-input id="delete_password" name="password" placeholder="Wachtwoord" autocomplete="current-password" />
                        <x-input-error for="password" />
                    </div>
                    <button type="submit" class="btn btn-danger" data-test="confirm-delete-user-button">Account definitief verwijderen</button>
                </form>
            </details>
        </div>
    </div>
</x-layouts.settings>
