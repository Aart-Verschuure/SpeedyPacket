{{--
    Beheerder: alle gebruikers van de applicatie. Accounts worden hier
    beheerd, maar niet verwijderd: dat doet een gebruiker alleen zelf.
--}}
<x-layouts.site title="Gebruikers" :breadcrumbs="[['title' => 'Gebruikers', 'url' => route('admin.users.index')]]">
    <div class="flex flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Gebruikers</h1>
            <p class="text-sm text-muted-foreground">Alle accounts: ontvangers, verzenders en medewerkers.</p>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-2 sm:grid-cols-[1fr_14rem_14rem_auto]">
            <div class="relative">
                <x-icon name="search" class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input name="zoek" value="{{ $filters['zoek'] }}" placeholder="Naam, gebruikersnaam of e-mail" class="input pl-9" aria-label="Zoeken">
            </div>
            <select name="rol" class="select h-9" aria-label="Rol">
                <option value="">Alle rollen</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected($filters['rol'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="sorteer" class="select h-9" aria-label="Sorteren">
                <option value="">Sorteren op naam</option>
                <option value="gedeactiveerd" @selected($filters['sorteer'] === 'gedeactiveerd')>Gedeactiveerd eerst</option>
                <option value="actief" @selected($filters['sorteer'] === 'actief')>Actief eerst</option>
            </select>
            <button type="submit" class="btn btn-outline">Zoeken</button>
        </form>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="p-3 font-medium">Naam</th>
                        <th class="hidden p-3 font-medium md:table-cell">E-mail</th>
                        <th class="p-3 font-medium">Rol</th>
                        <th class="hidden p-3 font-medium lg:table-cell">Distributiecentrum</th>
                        <th class="p-3 font-medium">2FA</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach ($users as $user)
                        <tr>
                            <td class="p-3">
                                <p class="font-medium">
                                    {{ $user['name'] }}
                                    @if (! $user['active'])
                                        <span class="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/40 dark:text-red-200">Gedeactiveerd</span>
                                    @endif
                                </p>
                                <p class="text-xs text-muted-foreground">{{ $user['username'] }}</p>
                            </td>
                            <td class="hidden p-3 md:table-cell">{{ $user['email'] }}</td>
                            <td class="p-3">{{ $user['role'] }}</td>
                            <td class="hidden p-3 lg:table-cell">{{ $user['distribution_center'] ?? '–' }}</td>
                            <td class="p-3">
                                @if ($user['two_factor'])
                                    <span title="Ingesteld"><x-icon name="shield-check" class="size-4 text-green-600" /></span>
                                @else
                                    <span title="Nog niet ingesteld"><x-icon name="shield-alert" class="size-4 text-amber-600" /></span>
                                @endif
                            </td>
                            <td class="p-3 text-right">
                                <a href="{{ route('admin.users.edit', $user['id']) }}" class="btn btn-sm btn-outline">Beheren</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $users->links('partials.pagination') }}
    </div>
</x-layouts.site>
