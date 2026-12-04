{{--
    Tweede stap van het inloggen: de 6-cijferige code uit de authenticator-app,
    of een herstelcode. De knop onderaan wisselt tussen de twee (zie data-toggle in ui.js).
--}}
<x-layouts.auth title="Tweestapsverificatie" description="Vul de code in die je authenticator-app laat zien, of gebruik een van je herstelcodes.">
    <div class="space-y-6">
        {{-- Met de code uit de app --}}
        <form method="POST" action="{{ route('two-factor.login.store') }}" id="two-factor-code" @class(['space-y-4', 'hidden' => $errors->has('recovery_code')])>
            @csrf
            <div class="grid gap-2">
                <label for="code" class="label">Verificatiecode</label>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" autofocus placeholder="123456" class="input h-12 text-center font-mono text-2xl tracking-[0.5em]">
                <x-input-error for="code" />
            </div>
            <button type="submit" class="btn btn-primary w-full">Doorgaan</button>
            <p class="text-center text-sm text-muted-foreground">
                of je kunt
                <button type="button" data-toggle-pair="#two-factor-code,#two-factor-recovery" class="cursor-pointer text-foreground underline underline-offset-4">inloggen met een herstelcode</button>
            </p>
        </form>

        {{-- Met een herstelcode --}}
        <form method="POST" action="{{ route('two-factor.login.store') }}" id="two-factor-recovery" @class(['space-y-4', 'hidden' => ! $errors->has('recovery_code')])>
            @csrf
            <div class="grid gap-2">
                <label for="recovery_code" class="label">Herstelcode</label>
                <input id="recovery_code" name="recovery_code" type="text" placeholder="Vul een herstelcode in" class="input">
                <x-input-error for="recovery_code" />
            </div>
            <button type="submit" class="btn btn-primary w-full">Doorgaan</button>
            <p class="text-center text-sm text-muted-foreground">
                of je kunt
                <button type="button" data-toggle-pair="#two-factor-code,#two-factor-recovery" class="cursor-pointer text-foreground underline underline-offset-4">inloggen met een verificatiecode</button>
            </p>
        </form>
    </div>
</x-layouts.auth>
