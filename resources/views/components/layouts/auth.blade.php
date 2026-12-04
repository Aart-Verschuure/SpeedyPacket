@props(['title' => '', 'description' => ''])
{{-- Layout voor inloggen, registreren en wachtwoord vergeten. --}}
<x-layouts.base :title="$title">
    <div class="grid min-h-svh lg:grid-cols-2">
        {{-- Linkerkant: merk --}}
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-[#3753a2] p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute -top-32 -right-32 size-96 rounded-full bg-sky-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-24 size-96 rounded-full bg-[#3753a2]/40 blur-3xl"></div>

            <a href="{{ route('home') }}" class="relative w-fit"><x-brand-logo size="lg" /></a>

            <div class="relative max-w-md">
                <h2 class="text-4xl font-extrabold tracking-tight">Snel en betrouwbaar pakketten versturen</h2>
                <p class="mt-4 text-lg text-blue-100">Log in om je zendingen te beheren en je pakketten te volgen van verzender tot voordeur.</p>
                <ul class="mt-8 space-y-4">
                    @foreach (['package-search' => 'Volg al je pakketten op één plek', 'clock' => 'Vandaag besteld, morgen in huis', 'map-pin' => 'Bezorging in heel Nederland'] as $icon => $text)
                        <li class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/20"><x-icon :name="$icon" class="size-5" /></span>
                            <span class="text-blue-50">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative text-sm text-blue-200">© {{ date('Y') }} SpeedyPacket</p>
        </div>

        {{-- Rechterkant: formulier --}}
        <div class="relative flex flex-col items-center justify-center bg-background p-6 md:p-10">
            <div class="absolute top-4 right-4"><x-theme-toggle /></div>

            <div class="w-full max-w-sm">
                <div class="flex flex-col gap-8">
                    <div class="flex flex-col gap-6">
                        <a href="{{ route('home') }}" class="w-fit lg:hidden"><x-brand-logo /></a>
                        <div class="space-y-2">
                            <h1 class="text-2xl font-bold tracking-tight">{{ $title }}</h1>
                            <p class="text-sm text-muted-foreground">{{ $description }}</p>
                        </div>
                    </div>
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</x-layouts.base>
