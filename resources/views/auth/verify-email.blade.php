<x-layouts.auth title="E-mailadres bevestigen" description="Bevestig je e-mailadres via de link in de e-mail die we je hebben gestuurd.">
    @if ($status === 'verification-link-sent')
        <div class="mb-4 text-center text-sm font-medium text-green-600">Er is een nieuwe bevestigingslink gestuurd naar het e-mailadres dat je bij het registreren hebt opgegeven.</div>
    @endif

    <div class="space-y-6 text-center">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn bg-secondary text-secondary-foreground hover:bg-secondary/80">Bevestigingsmail opnieuw sturen</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="mx-auto block cursor-pointer text-sm underline underline-offset-4">Uitloggen</button>
        </form>
    </div>
</x-layouts.auth>
