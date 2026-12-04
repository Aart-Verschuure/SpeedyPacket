{{-- De publieke homepagina. --}}
@php
    $navItems = [
        'Pakket volgen' => route('volgen'),
        'Versturen' => '#versturen',
        'Tarieven' => '#tarieven',
        'Zakelijk' => '#zakelijk',
        'Klantenservice' => '#service',
    ];

    $quickActions = [
        ['icon' => 'package-search', 'title' => 'Pakket volgen', 'text' => 'Zie direct waar je pakket is en wanneer het bezorgd wordt.', 'url' => route('volgen')],
        ['icon' => 'send', 'title' => 'Pakket versturen', 'text' => 'Meld je pakket online aan en print het verzendlabel.', 'url' => route('packages.create')],
        ['icon' => 'rotate-ccw', 'title' => 'Retour aanmelden', 'text' => 'Stuur een pakket eenvoudig terug naar de afzender.', 'url' => route('retours.index')],
        ['icon' => 'map-pin', 'title' => 'Ophaalpunt vinden', 'text' => 'Niet thuis? Haal je pakket op bij een punt in de buurt.', 'url' => route('pickup-points.index')],
    ];

    $steps = [
        ['icon' => 'package', 'title' => 'Aangemeld', 'text' => 'De verzender meldt het pakket aan en pakt het in.'],
        ['icon' => 'warehouse', 'title' => 'Distributiecentrum', 'text' => 'Het pakket wordt gesorteerd in ons distributiecentrum.'],
        ['icon' => 'building-2', 'title' => 'Verzamelpunt', 'text' => 'Daarna gaat het naar het lokale verzamelpunt in jouw provincie.'],
        ['icon' => 'truck', 'title' => 'Bezorgd', 'text' => 'Onze koerier bezorgt het bij jou, de buren of een ophaalpunt.'],
    ];

    $rates = [
        ['name' => 'Brievenbuspakje', 'size' => 'Tot 2 kg · max. 38 × 26 × 3 cm', 'prefill' => ['gewicht' => 2, 'lengte' => 38, 'breedte' => 26, 'hoogte' => 3], 'price' => '4,25'],
        ['name' => 'Klein pakket', 'size' => 'Tot 5 kg · max. 60 × 40 × 30 cm', 'prefill' => ['gewicht' => 5, 'lengte' => 60, 'breedte' => 40, 'hoogte' => 30], 'price' => '6,95', 'popular' => true],
        ['name' => 'Middel pakket', 'size' => 'Tot 10 kg · max. 100 × 50 × 50 cm', 'prefill' => ['gewicht' => 10, 'lengte' => 100, 'breedte' => 50, 'hoogte' => 50], 'price' => '9,50'],
        ['name' => 'Groot pakket', 'size' => 'Tot 23 kg · max. 175 × 78 × 58 cm', 'prefill' => ['gewicht' => 23, 'lengte' => 175, 'breedte' => 78, 'hoogte' => 58], 'price' => '14,95'],
    ];

    $faqs = [
        'Waar vind ik mijn trackingcode?' => 'Je trackingcode staat in de verzendbevestiging die je van de webwinkel of afzender hebt ontvangen, en op het verzendlabel van het pakket.',
        'Ik was niet thuis, wat nu?' => 'Onze koerier probeert het pakket bij de buren af te geven. Lukt dat niet, dan brengen we het naar een ophaalpunt in de buurt. Je ziet dit terug in de track & trace.',
        'Mijn pakket is beschadigd aangekomen.' => 'Vervelend! Maak foto’s van de verpakking en de inhoud en neem contact op met de afzender. Zij kunnen bij ons een melding maken.',
        'Hoe stuur ik een pakket retour?' => 'Meld de retour aan bij de webwinkel. Je ontvangt dan een retourlabel waarmee je het pakket bij een ophaalpunt kunt afgeven.',
    ];

    $footer = [
        'Ontvangen' => ['Pakket volgen', 'Ophaalpunt vinden', 'Bezorgvoorkeuren'],
        'Versturen' => ['Tarieven', 'Pakket aanmelden', 'Retour aanmelden'],
        'Over ons' => ['Zakelijk', 'Klantenservice', 'Privacy & cookies'],
    ];
@endphp
<x-layouts.base title="Pakketten versturen en volgen">
    <div class="min-h-screen bg-white text-slate-800 antialiased">
        {{-- Bovenbalk --}}
        <div class="hidden bg-blue-950 text-xs text-blue-100 md:block">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-2">
                <div class="flex gap-5">
                    <a href="#" class="font-semibold text-white">Particulier</a>
                    <a href="#zakelijk" class="hover:text-white">Zakelijk</a>
                </div>
                <div class="flex items-center gap-2">
                    <x-icon name="clock" class="size-3.5" />
                    Klantenservice bereikbaar {{ config('contact.hours') }}
                </div>
            </div>
        </div>

        {{-- Navigatie --}}
        <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-4">
                <a href="#" class="flex items-center gap-2">
                    <img src="/images/logo_speedypacket.png" alt="SpeedyPacket logo" class="h-10 w-auto">
                    <span class="text-xl font-extrabold tracking-tight"><span class="text-[#3753a2]">Speedy</span><span class="text-[#1f2f40]">Packet</span></span>
                </a>

                <nav class="hidden items-center gap-1 lg:flex">
                    @foreach ($navItems as $label => $url)
                        <a href="{{ $url }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-blue-950">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="hidden items-center gap-2 lg:flex">
                    @include('partials.welcome-account-links')
                </div>

                <button type="button" data-toggle="#welcome-menu" class="rounded-md p-2 text-blue-950 lg:hidden" aria-label="Menu openen">
                    <x-icon name="menu" class="size-6" />
                </button>
            </div>

            <div id="welcome-menu" class="hidden flex-col border-t border-slate-200 px-6 py-4 lg:hidden">
                <nav class="flex flex-col">
                    @foreach ($navItems as $label => $url)
                        <a href="{{ $url }}" class="py-2 font-medium text-slate-700">{{ $label }}</a>
                    @endforeach
                </nav>
                <div class="mt-4 flex gap-2">
                    @include('partials.welcome-account-links')
                </div>
            </div>
        </header>

        <main>
            {{-- Blauwe banner --}}
            <section id="volgen" class="relative overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-blue-800">
                <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-orange-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-32 -left-16 size-96 rounded-full bg-sky-400/10 blur-3xl"></div>
                <div class="relative h-40"></div>
            </section>

            {{-- Snelle acties --}}
            <section class="relative z-10 mx-auto -mt-28 max-w-7xl px-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($quickActions as $action)
                        <a href="{{ $action['url'] }}" class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-200/50 transition hover:-translate-y-1 hover:border-orange-300">
                            <span class="flex size-12 items-center justify-center rounded-xl bg-orange-50 text-orange-500 transition group-hover:bg-orange-500 group-hover:text-white">
                                <x-icon :name="$action['icon']" class="size-6" />
                            </span>
                            <h3 class="mt-4 font-bold text-blue-950">{{ $action['title'] }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $action['text'] }}</p>
                            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-orange-600">
                                Meer info
                                <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" />
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            {{-- Hoe werkt het --}}
            <section id="versturen" class="mx-auto max-w-7xl px-6 py-20">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold text-orange-600 uppercase">Zo werkt het</p>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-blue-950">Van verzender tot voordeur</h2>
                    <p class="mt-3 text-slate-600">Elk pakket doorloopt dezelfde route. In de track &amp; trace zie je precies bij welke stap jouw pakket is.</p>
                </div>
                <div class="mt-12 grid gap-8 md:grid-cols-4">
                    @foreach ($steps as $step)
                        <div class="relative">
                            @if (! $loop->last)
                                <div class="absolute top-7 left-16 hidden h-0.5 w-[calc(100%-4rem)] bg-slate-200 md:block"></div>
                            @endif
                            <span class="relative flex size-14 items-center justify-center rounded-full bg-blue-950 text-white">
                                <x-icon :name="$step['icon']" class="size-6" />
                                <span class="absolute -top-1 -right-1 flex size-6 items-center justify-center rounded-full bg-orange-500 text-xs font-bold">{{ $loop->iteration }}</span>
                            </span>
                            <h3 class="mt-4 font-bold text-blue-950">{{ $step['title'] }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $step['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Tarieven --}}
            <section id="tarieven" class="bg-slate-50 py-20">
                <div class="mx-auto max-w-7xl px-6">
                    <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                        <div>
                            <p class="text-sm font-semibold text-orange-600 uppercase">Tarieven</p>
                            <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-blue-950">Pakket versturen binnen Nederland</h2>
                        </div>
                        <p class="text-sm text-slate-500">Prijzen per pakket, inclusief btw en track &amp; trace.</p>
                    </div>
                    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($rates as $rate)
                            <div @class(['relative rounded-2xl bg-white p-6', 'border-2 border-orange-500 shadow-lg' => $rate['popular'] ?? false, 'border border-slate-200' => ! ($rate['popular'] ?? false)])>
                                @if ($rate['popular'] ?? false)
                                    <span class="absolute -top-3 left-6 rounded-full bg-orange-500 px-3 py-0.5 text-xs font-semibold text-white">Meest gekozen</span>
                                @endif
                                <x-icon name="package" class="size-8 text-blue-900" />
                                <h3 class="mt-4 font-bold text-blue-950">{{ $rate['name'] }}</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ $rate['size'] }}</p>
                                <p class="mt-6 text-3xl font-extrabold text-blue-950"><span class="text-base font-medium text-slate-500">€ </span>{{ $rate['price'] }}</p>
                                <a href="{{ route('packages.create', $rate['prefill']) }}" class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-900">Verstuur dit pakket</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Zakelijk --}}
            <section id="zakelijk" class="mx-auto max-w-7xl px-6 py-20">
                <div class="grid overflow-hidden rounded-3xl bg-blue-950 lg:grid-cols-2">
                    <div class="p-10 lg:p-14">
                        <p class="text-sm font-semibold text-orange-400 uppercase">Voor webwinkels</p>
                        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-white">Verstuur je bestellingen met SpeedyPacket</h2>
                        <p class="mt-4 text-blue-100">Koppel je webshop via onze API, meld pakketten automatisch aan en houd je klanten op de hoogte met track &amp; trace.</p>
                        <ul class="mt-6 space-y-3 text-blue-100">
                            @foreach (['Eenvoudige API-koppeling met je webshop', 'Overzicht van al je zendingen en retouren', 'Maandelijkse facturatie'] as $item)
                                <li class="flex items-center gap-3"><x-icon name="shield-check" class="size-5 shrink-0 text-orange-400" />{{ $item }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="mt-8 inline-flex items-center gap-2 rounded-full bg-orange-500 px-6 py-3 font-semibold text-white transition hover:bg-orange-600">
                            Zakelijk account aanmaken
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                    <div class="grid grid-cols-2 gap-4 bg-blue-900/50 p-10 lg:p-14">
                        @foreach ([['truck', '12', 'provincies bezorgd'], ['clock', '24u', 'levertijd in Nederland'], ['warehouse', '24/7', 'sorteren in onze centra'], ['leaf', 'CO₂', 'slimme ritplanning']] as [$icon, $value, $label])
                            <div class="flex flex-col justify-between rounded-2xl bg-white/5 p-5 ring-1 ring-white/10">
                                <x-icon :name="$icon" class="size-6 text-orange-400" />
                                <div class="mt-6">
                                    <p class="text-3xl font-extrabold text-white">{{ $value }}</p>
                                    <p class="text-sm text-blue-200">{{ $label }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Klantenservice / veelgestelde vragen. <details name="faq">: er staat er steeds één open. --}}
            <section id="service" class="bg-slate-50 py-20">
                <div class="mx-auto grid max-w-7xl gap-12 px-6 lg:grid-cols-3">
                    <div>
                        <p class="text-sm font-semibold text-orange-600 uppercase">Klantenservice</p>
                        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-blue-950">Veelgestelde vragen</h2>
                        <p class="mt-3 text-slate-600">Staat je vraag er niet tussen? Neem dan contact op met onze klantenservice.</p>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <a href="mailto:{{ config('contact.email') }}" class="inline-flex items-center gap-2 rounded-full border border-blue-950 px-5 py-2.5 text-sm font-semibold text-blue-950 transition hover:bg-blue-950 hover:text-white"><x-icon name="mail" />Mail ons</a>
                            <a href="{{ config('contact.phone_href') }}" class="inline-flex items-center gap-2 rounded-full border border-blue-950 px-5 py-2.5 text-sm font-semibold text-blue-950 transition hover:bg-blue-950 hover:text-white"><x-icon name="phone" />{{ config('contact.phone') }}</a>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white lg:col-span-2">
                        @foreach ($faqs as $question => $answer)
                            <details name="faq" class="group" @if ($loop->first) open @endif>
                                <summary class="flex w-full cursor-pointer list-none items-center justify-between gap-4 px-6 py-5 text-left font-semibold text-blue-950 [&::-webkit-details-marker]:hidden">
                                    {{ $question }}
                                    <x-icon name="chevron-down" class="size-5 shrink-0 text-orange-500 transition group-open:rotate-180" />
                                </summary>
                                <p class="px-6 pb-5 text-slate-600">{{ $answer }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>
        </main>

        {{-- Footer --}}
        <footer class="bg-blue-950 text-blue-200">
            <div class="mx-auto grid max-w-7xl gap-10 px-6 py-14 md:grid-cols-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-lg bg-white px-3 py-1.5">
                        <img src="/images/logo_speedypacket.png" alt="SpeedyPacket logo" class="h-7 w-auto">
                        <span class="text-lg font-extrabold tracking-tight"><span class="text-[#3753a2]">Speedy</span><span class="text-[#1f2f40]">Packet</span></span>
                    </div>
                    <p class="mt-4 text-sm">Snel en betrouwbaar pakketten bezorgen in heel Nederland.</p>
                </div>
                @foreach ($footer as $title => $links)
                    <div>
                        <h4 class="font-semibold text-white">{{ $title }}</h4>
                        <ul class="mt-4 space-y-2 text-sm">
                            @foreach ($links as $link)
                                <li><a href="{{ $link === 'Pakket volgen' ? route('volgen') : '#' }}" class="hover:text-white">{{ $link }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-white/10">
                <p class="mx-auto max-w-7xl px-6 py-6 text-xs text-blue-300">© {{ date('Y') }} SpeedyPacket. Alle rechten voorbehouden.</p>
            </div>
        </footer>

        <x-chatbot />
    </div>
</x-layouts.base>
