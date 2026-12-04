{{-- Snelle links naar de klantenservice, onderaan de pagina's van klanten. --}}
@php
    $links = [
        ['icon' => 'mail', 'title' => 'Mail ons', 'text' => config('contact.email'), 'href' => 'mailto:'.config('contact.email')],
        ['icon' => 'phone', 'title' => 'Bel ons', 'text' => config('contact.phone'), 'href' => config('contact.phone_href')],
        ['icon' => 'package-search', 'title' => 'Pakket volgen', 'text' => 'Met je trackingcode en postcode', 'href' => route('volgen')],
        ['icon' => 'circle-help', 'title' => 'Veelgestelde vragen', 'text' => 'Bezorging, retour, tarieven', 'href' => '/#service'],
    ];
@endphp
<section class="mt-8 rounded-2xl border bg-card p-5 sm:p-6">
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-lg font-bold">Hulp nodig?</h2>
        <p class="text-sm text-muted-foreground">Klantenservice bereikbaar {{ config('contact.hours') }}</p>
    </div>
    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($links as $link)
            <li>
                <a href="{{ $link['href'] }}" class="flex h-full items-center gap-3 rounded-xl border p-4 transition hover:border-[#3753a2]/40 hover:bg-muted/50">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#3753a2]/10 text-[#3753a2]">
                        <x-icon :name="$link['icon']" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block font-semibold">{{ $link['title'] }}</span>
                        <span class="block truncate text-sm text-muted-foreground">{{ $link['text'] }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
