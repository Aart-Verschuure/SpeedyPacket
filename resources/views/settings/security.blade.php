{{-- Instellingen: wachtwoord wijzigen, tweestapsverificatie (verplicht) en passkeys. --}}
<x-layouts.settings title="Beveiliging">
    <h1 class="sr-only">Beveiliging</h1>

    {{-- Wachtwoord --}}
    <div class="space-y-6">
        <x-heading :small="true" title="Wachtwoord wijzigen" description="Gebruik een lang, willekeurig wachtwoord om je account veilig te houden" />

        <form method="POST" action="{{ route('user-password.update') }}" class="space-y-6">
            @csrf
            @method('PUT')
            <div class="grid gap-2">
                <label for="current_password" class="label">Huidig wachtwoord</label>
                <x-password-input id="current_password" autocomplete="current-password" placeholder="Huidig wachtwoord" class="mt-1" />
                <x-input-error for="current_password" />
            </div>
            <div class="grid gap-2">
                <label for="password" class="label">Nieuw wachtwoord</label>
                <x-password-input id="password" autocomplete="new-password" placeholder="Nieuw wachtwoord" passwordrules="{{ $passwordRules }}" class="mt-1" />
                <x-input-error for="password" />
            </div>
            <div class="grid gap-2">
                <label for="password_confirmation" class="label">Bevestig wachtwoord</label>
                <x-password-input id="password_confirmation" autocomplete="new-password" placeholder="Bevestig wachtwoord" passwordrules="{{ $passwordRules }}" class="mt-1" />
                <x-input-error for="password_confirmation" />
            </div>
            <button type="submit" class="btn bg-primary text-primary-foreground hover:bg-primary/90" data-test="update-password-button">Opslaan</button>
        </form>
    </div>

    {{-- Tweestapsverificatie (Fortify) --}}
    @if ($canManageTwoFactor)
        <div class="space-y-6">
            <x-heading :small="true" title="Tweestapsverificatie" description="Beheer je tweestapsverificatie" />

            @if ($twoFactorEnabled)
                <div class="flex flex-col items-start space-y-4">
                    <p class="text-sm text-muted-foreground">Bij het inloggen vul je een code in uit de authenticator-app op je telefoon (bijvoorbeeld Google Authenticator of Microsoft Authenticator).</p>

                    <form method="POST" action="{{ route('two-factor.disable') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Tweestapsverificatie uitzetten</button>
                    </form>

                    {{-- Herstelcodes --}}
                    <div class="w-full rounded-xl border p-6">
                        <h3 class="flex items-center gap-3 font-semibold"><x-icon name="lock-keyhole" class="size-4" />Herstelcodes</h3>
                        <p class="mt-1 text-sm text-muted-foreground">Met een herstelcode kom je weer in je account als je je telefoon kwijt bent. Bewaar ze op een veilige plek.</p>

                        <details class="mt-4" @if (session('status') === 'recovery-codes-generated') open @endif>
                            <summary class="btn btn-outline list-none"><x-icon name="eye" />Herstelcodes tonen</summary>
                            <div class="mt-4 grid gap-1 rounded-lg bg-muted p-4 font-mono text-sm">
                                @foreach ($recoveryCodes as $code)
                                    <div>{{ $code }}</div>
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="mt-3">
                                @csrf
                                <button type="submit" class="btn btn-outline"><x-icon name="refresh-cw" />Nieuwe codes maken</button>
                            </form>
                            <p class="mt-2 text-xs text-muted-foreground">Elke code werkt één keer. Na het maken van nieuwe codes werken de oude niet meer.</p>
                        </details>
                    </div>
                </div>
            @elseif ($setup)
                {{-- Stap 2: QR-code scannen en de code invullen om te bevestigen. --}}
                <div class="space-y-4 rounded-xl border p-6">
                    <p class="font-medium">Tweestapsverificatie inschakelen</p>
                    <p class="text-sm text-muted-foreground">Scan de QR-code met je authenticator-app, of typ de sleutel over. Vul daarna de code in die de app laat zien.</p>
                    <div class="w-fit rounded-lg border bg-white p-3">{!! $setup['qr'] !!}</div>
                    <div class="flex items-center gap-2">
                        <code class="rounded bg-muted px-2 py-1 text-sm break-all">{{ $setup['key'] }}</code>
                        <button type="button" data-copy="{{ $setup['key'] }}" title="Sleutel kopiëren" class="rounded-md p-1.5 text-muted-foreground hover:bg-muted"><x-icon name="copy" /></button>
                    </div>

                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="grid gap-2 sm:max-w-xs">
                        @csrf
                        <label for="code" class="label">Verificatiecode</label>
                        <input id="code" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" autofocus placeholder="123456" class="input h-11 text-center font-mono text-xl tracking-[0.4em]">
                        <x-input-error for="code" bag="confirmTwoFactorAuthentication" />
                        <button type="submit" class="btn btn-primary"><x-icon name="shield-check" />Bevestigen</button>
                    </form>
                </div>
            @else
                <div class="flex flex-col items-start space-y-4">
                    <p class="text-sm text-muted-foreground">Tweestapsverificatie is verplicht. Na het instellen vul je bij het inloggen ook een code in uit een authenticator-app op je telefoon (bijvoorbeeld Google Authenticator of Microsoft Authenticator).</p>
                    <form method="POST" action="{{ route('two-factor.enable') }}">
                        @csrf
                        <button type="submit" class="btn bg-primary text-primary-foreground hover:bg-primary/90">Tweestapsverificatie instellen</button>
                    </form>
                </div>
            @endif
        </div>
    @endif

    {{-- Passkeys --}}
    @if ($canManagePasskeys)
        <div class="space-y-6">
            <x-heading :small="true" title="Passkeys" description="Beheer je passkeys om zonder wachtwoord in te loggen" />

            <div class="overflow-hidden rounded-lg border">
                @forelse ($passkeys as $passkey)
                    <div class="flex items-center justify-between border-b p-4 last:border-b-0">
                        <div class="flex items-center gap-4">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-muted"><x-icon name="key-round" class="size-5 text-muted-foreground" /></div>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2.5">
                                    <p class="font-medium tracking-tight">{{ $passkey['name'] }}</p>
                                    @if ($passkey['authenticator'])
                                        <span class="rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium tracking-wide text-muted-foreground uppercase ring-1 ring-border ring-inset">{{ $passkey['authenticator'] }}</span>
                                    @endif
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    Toegevoegd {{ $passkey['created_at_diff'] }}
                                    @if ($passkey['last_used_at_diff']) <span class="mx-1 text-muted-foreground/50">/</span> Laatst gebruikt {{ $passkey['last_used_at_diff'] }} @endif
                                </p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('passkey.destroy', $passkey['id']) }}" data-confirm="Weet je zeker dat je de passkey &quot;{{ $passkey['name'] }}&quot; wilt verwijderen? Je kunt er daarna niet meer mee inloggen.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-ghost text-destructive hover:bg-destructive/10"><x-icon name="trash-2" /><span class="sr-only">Verwijderen</span></button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center">
                        <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-muted"><x-icon name="key-round" class="size-7 text-muted-foreground" /></div>
                        <p class="font-medium">Nog geen passkeys</p>
                        <p class="mt-1 text-sm text-muted-foreground">Voeg een passkey toe om zonder wachtwoord in te loggen</p>
                    </div>
                @endforelse
            </div>

            {{-- Een passkey toevoegen gaat via de browser (passkeys.js). --}}
            <div data-passkey="register">
                <p class="hidden text-sm text-muted-foreground" data-passkey-unsupported>Deze browser ondersteunt geen passkeys.</p>
                <details class="hidden" data-passkey-supported>
                    <summary class="btn btn-outline list-none">Passkey toevoegen</summary>
                    <form class="mt-4 space-y-4 rounded-lg border bg-muted/50 p-4" data-passkey-form>
                        <div class="grid gap-2">
                            <label for="passkey-name" class="label">Naam van de passkey</label>
                            <input id="passkey-name" type="text" placeholder="bijv. laptop of telefoon" class="input" data-passkey-name>
                            <p class="text-xs text-muted-foreground">Met een naam herken je deze passkey later.</p>
                        </div>
                        <p class="input-error hidden" data-passkey-error></p>
                        <button type="submit" class="btn bg-primary text-primary-foreground hover:bg-primary/90">Passkey registreren</button>
                    </form>
                </details>
            </div>
        </div>
    @endif
</x-layouts.settings>
