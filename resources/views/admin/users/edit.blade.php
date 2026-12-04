{{-- Beheerder: rol en distributiecentrum van een gebruiker aanpassen, account (de)activeren, 2FA resetten. --}}
<x-layouts.site :title="'Gebruiker '.$user['name']" :breadcrumbs="[['title' => 'Gebruikers', 'url' => route('admin.users.index')], ['title' => $user['name'], 'url' => route('admin.users.edit', $user['id'])]]">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">{{ $user['name'] }}</h1>
            <p class="text-sm text-muted-foreground">Account sinds {{ $user['created_at'] }}</p>
        </div>

        @if ($user['deactivated_at'])
            <p class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-200/10 dark:bg-red-700/10 dark:text-red-200">
                Dit account is gedeactiveerd sinds {{ $user['deactivated_at'] }}. De gebruiker kan niet inloggen.
            </p>
        @endif

        <dl class="card grid gap-4 sm:grid-cols-2">
            <x-detail label="Gebruikersnaam (kan niet veranderd worden)" :value="$user['username']" />
            <x-detail label="E-mail" :value="$user['email']" />
            <x-detail label="Telefoon" :value="$user['phone_number']" />
            <x-detail label="Adres" :value="$user['address']" />
            <x-detail label="Tweestapsverificatie" :value="$user['two_factor'] ? 'Ingesteld' : 'Nog niet ingesteld (moet bij volgende login)'" />
        </dl>

        <form method="POST" action="{{ route('admin.users.update', $user['id']) }}" class="card grid gap-4">
            @csrf
            @method('PUT')
            <div class="grid gap-2">
                <label for="role" class="label">Rol</label>
                <select id="role" name="role" class="select">
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user['role']) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error for="role" />
            </div>

            <div class="grid gap-2">
                <label for="distribution_center_id" class="label">Distributiecentrum (voor medewerkers en koeriers)</label>
                <select id="distribution_center_id" name="distribution_center_id" class="select">
                    <option value="">Geen</option>
                    @foreach ($distributionCenters as $dc)
                        <option value="{{ $dc->id }}" @selected(old('distribution_center_id', $user['distribution_center_id']) == $dc->id)>{{ $dc->name }}</option>
                    @endforeach
                </select>
                <x-input-error for="distribution_center_id" />
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Opslaan</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Annuleren</a>
            </div>
        </form>

        <section class="card grid gap-4">
            <h2 class="font-semibold">Toegang</h2>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm">
                    <p class="font-medium">Account</p>
                    <p class="text-muted-foreground">
                        {{ $user['deactivated_at'] ? 'Gedeactiveerd: inloggen kan niet. Gegevens blijven bewaard.' : 'Actief. Na deactiveren kan de gebruiker niet meer inloggen.' }}
                    </p>
                </div>
                @if ($user['deactivated_at'])
                    <form method="POST" action="{{ route('admin.users.activate', $user['id']) }}" data-confirm="{{ $user['name'] }} weer activeren? De gebruiker kan daarna weer inloggen.">
                        @csrf
                        <button type="submit" class="btn btn-outline">Activeren</button>
                    </form>
                @elseif (! $user['is_self'])
                    <form method="POST" action="{{ route('admin.users.deactivate', $user['id']) }}" data-confirm="{{ $user['name'] }} deactiveren? De gebruiker wordt uitgelogd en kan niet meer inloggen tot je het account weer activeert. Er wordt niets verwijderd.">
                        @csrf
                        <button type="submit" class="btn btn-danger">Deactiveren</button>
                    </form>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t pt-4">
                <div class="text-sm">
                    <p class="font-medium">Tweestapsverificatie</p>
                    <p class="text-muted-foreground">Bijvoorbeeld als de gebruiker zijn telefoon kwijt is. Hij stelt 2FA opnieuw in bij de volgende login.</p>
                </div>
                <form method="POST" action="{{ route('admin.users.reset-two-factor', $user['id']) }}" data-confirm="2FA van {{ $user['name'] }} resetten? De huidige authenticator-app en herstelcodes werken daarna niet meer. Bij de volgende keer inloggen moet de gebruiker 2FA opnieuw instellen.">
                    @csrf
                    <button type="submit" class="btn btn-danger" @disabled(! $user['two_factor'])>2FA resetten</button>
                </form>
            </div>

            <x-input-error for="status" />
        </section>
    </div>
</x-layouts.site>
