@props([
    'title' => null,        // titel in het tabblad van de browser
    'heading' => null,      // grote kop in de blauwe banner (optioneel)
    'description' => null,  // tekst onder de grote kop (optioneel)
    'breadcrumbs' => [],    // kruimelpad: [['title' => ..., 'url' => ...], ...]
    'bare' => false,        // true: inhoud niet in een wit vlak zetten (dashboard)
])
{{-- Layout voor ingelogde gebruikers, in dezelfde stijl als de homepagina. --}}
@php
    $user = auth()->user();
    $role = $user->roleName();

    // Elke rol heeft een eigen menu met alleen de pagina's die hij nodig heeft.
    $navItems = match ($role) {
        'verzender' => [
            'Dashboard' => route('dashboard'),
            'Mijn zendingen' => route('packages.index'),
            'Aanmelden' => route('packages.create'),
            'Tarieven' => route('rates.index'),
            'Volgen' => route('volgen'),
        ],
        'coordinator' => [
            'Distributiecentrum' => route('dc.index'),
            'Medewerkers' => route('dc.staff.index'),
            'Scannen' => route('dc.scan'),
            'Taken' => route('dc.tasks.index'),
            'Volgen' => route('volgen'),
        ],
        'magazijnmedewerker' => [
            'Distributiecentrum' => route('dc.index'),
            'Scannen' => route('dc.scan'),
            'Taken' => route('dc.tasks.index'),
            'Volgen' => route('volgen'),
        ],
        'koerier' => [
            'Mijn rit' => route('courier.index'),
            'Scannen' => route('courier.scan'),
            'Verkeersinformatie' => route('courier.traffic'),
        ],
        'beheerder' => [
            'Gebruikers' => route('admin.users.index'),
            'Distributiecentrum' => route('dc.index'),
            'Medewerkers' => route('dc.staff.index'),
            'Taken' => route('dc.tasks.index'),
            'Koerier' => route('courier.index'),
            'Zendingen' => route('packages.index'),
            'Volgen' => route('volgen'),
        ],
        default => [
            'Dashboard' => route('dashboard'),
            'Bestellen' => route('orders.create'),
            'Mijn bestellingen' => route('orders.index'),
            'Volgen' => route('volgen'),
            'Retour' => route('retours.index'),
            'Ophaalpunten' => route('pickup-points.index'),
        ],
    };

    $current = '/'.ltrim(request()->path(), '/');
    $pathOf = fn (string $url) => '/'.ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/');
    $isCurrent = fn (string $url) => $current === $pathOf($url);
    $isCurrentOrChild = fn (string $url) => $isCurrent($url) || str_starts_with($current, rtrim($pathOf($url), '/').'/');

    // Is een menu-item actief? Het overzicht niet op de "nieuw"-pagina, en
    // "Distributiecentrum" / "Mijn rit" niet op scannen of taken.
    $isActive = function (string $title, string $url) use ($navItems, $isCurrent, $isCurrentOrChild) {
        if (in_array($title, ['Mijn zendingen', 'Zendingen'])) {
            return $isCurrentOrChild($url) && ! $isCurrent(route('packages.create'));
        }
        if ($title === 'Mijn bestellingen') {
            return $isCurrentOrChild($url) && ! $isCurrent(route('orders.create'));
        }
        if (in_array($title, ['Distributiecentrum', 'Mijn rit'])) {
            $otherActive = collect($navItems)->except($title)->contains(fn ($other) => $isCurrentOrChild($other));

            return $isCurrent($url) || ($isCurrentOrChild($url) && ! $otherActive);
        }

        return $isCurrentOrChild($url);
    };
@endphp

<x-layouts.base :title="$title">
    <div class="flex min-h-screen flex-col bg-background">
        {{-- Bovenbalk --}}
        <div class="hidden bg-blue-950 text-xs text-blue-100 md:block">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-2">
                <a href="{{ route('home') }}" class="hover:text-white">← Naar de homepagina</a>
                <div class="flex items-center gap-2">
                    <x-icon name="clock" class="size-3.5" />
                    Klantenservice bereikbaar {{ config('contact.hours') }}
                </div>
            </div>
        </div>

        {{-- Menubalk --}}
        <header class="sticky top-0 z-40 border-b bg-background/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-3">
                <a href="{{ route('home') }}" class="shrink-0" aria-label="Naar de homepagina">
                    <x-brand-logo />
                </a>

                <nav class="hidden items-center gap-1 lg:flex">
                    @foreach ($navItems as $navTitle => $url)
                        <a href="{{ $url }}" @class([
                            'rounded-md px-3 py-2 text-sm font-medium transition',
                            'bg-[#3753a2]/10 text-[#3753a2]' => $isActive($navTitle, $url),
                            'text-muted-foreground hover:bg-muted hover:text-foreground' => ! $isActive($navTitle, $url),
                        ])>{{ $navTitle }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    <x-theme-toggle />

                    {{-- Gebruikersmenu --}}
                    <details class="dropdown relative">
                        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full border py-1 pr-3 pl-1 text-sm font-medium transition hover:bg-muted">
                            <span class="flex size-7 items-center justify-center rounded-full bg-[#3753a2] text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="hidden max-w-40 flex-col text-left leading-tight sm:flex">
                                <span class="truncate">{{ $user->name }}</span>
                                <span class="truncate text-xs font-normal text-muted-foreground">{{ \App\Models\role::LABELS[$role] ?? '' }}</span>
                            </span>
                            <x-icon name="chevron-down" class="size-4 text-muted-foreground" />
                        </summary>
                        <div class="absolute right-0 z-50 mt-2 w-56 rounded-md border bg-popover p-1 text-popover-foreground shadow-md">
                            <div class="px-2 py-1.5 text-sm">
                                <p class="truncate font-medium">{{ $user->name }}</p>
                                <p class="truncate text-xs text-muted-foreground">{{ $user->email }}</p>
                            </div>
                            <hr class="-mx-1 my-1">
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent">
                                <x-icon name="settings" class="text-muted-foreground" />
                                Instellingen
                            </a>
                            <hr class="-mx-1 my-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent" data-test="logout-button">
                                    <x-icon name="log-out" class="text-muted-foreground" />
                                    Uitloggen
                                </button>
                            </form>
                        </div>
                    </details>

                    {{-- Menu op de telefoon --}}
                    <button type="button" data-toggle="#mobile-menu" class="rounded-md p-2 lg:hidden" aria-label="Menu openen">
                        <x-icon name="menu" class="size-6" />
                    </button>
                </div>
            </div>

            <nav id="mobile-menu" class="hidden flex-col border-t px-6 py-3 lg:hidden">
                @foreach ($navItems as $navTitle => $url)
                    <a href="{{ $url }}" class="rounded-md px-3 py-2 font-medium {{ $isActive($navTitle, $url) ? 'text-[#3753a2]' : 'text-muted-foreground' }}">{{ $navTitle }}</a>
                @endforeach
            </nav>
        </header>

        {{-- Blauwe banner, zoals op de homepagina --}}
        <div class="relative overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-blue-800">
            <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-orange-500/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-16 size-96 rounded-full bg-sky-400/10 blur-3xl"></div>

            <div class="relative mx-auto max-w-7xl px-6 pt-6 pb-36">
                @if (count($breadcrumbs) > 0)
                    <nav aria-label="Kruimelpad" class="flex flex-wrap items-center gap-1 text-sm text-blue-200">
                        @foreach ($breadcrumbs as $crumb)
                            <span class="flex items-center gap-1">
                                @if (! $loop->first)
                                    <x-icon name="chevron-right" class="size-4" />
                                @endif
                                @if ($loop->last)
                                    <span class="font-semibold text-white">{{ $crumb['title'] }}</span>
                                @else
                                    <a href="{{ $crumb['url'] }}" class="hover:text-white">{{ $crumb['title'] }}</a>
                                @endif
                            </span>
                        @endforeach
                    </nav>
                @endif

                @if ($heading)
                    <div class="mt-4">
                        <h1 class="text-3xl font-extrabold tracking-tight text-white md:text-4xl">{{ $heading }}</h1>
                        @if ($description)
                            <p class="mt-2 text-blue-100">{{ $description }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Inhoud, schuift over de banner heen --}}
        <main class="relative z-10 mx-auto -mt-28 w-full max-w-7xl flex-1 px-4 pb-16 sm:px-6">
            @if ($bare)
                {{ $slot }}
            @else
                <div class="rounded-2xl border bg-card p-2 text-card-foreground shadow-lg shadow-slate-900/5 sm:p-4">
                    {{ $slot }}
                </div>
            @endif

            {{-- Klanten krijgen onderaan snelle links naar de klantenservice --}}
            @if (in_array($role, ['ontvanger', 'verzender']))
                <x-contact-strip />
            @endif
        </main>

        <footer class="bg-blue-950 text-blue-200">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-6 py-6 text-sm">
                <a href="{{ route('home') }}" aria-label="Naar de homepagina"><x-brand-logo /></a>
                <p class="text-xs text-blue-300">© {{ date('Y') }} SpeedyPacket. Alle rechten voorbehouden.</p>
            </div>
        </footer>
    </div>
</x-layouts.base>
