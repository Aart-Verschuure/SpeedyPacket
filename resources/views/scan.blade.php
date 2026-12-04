{{--
    Scannen voor het distributiecentrum en de koerier: met de camera (scanner.js),
    met een handscanner (die typt de code in het veld + Enter) of door de code zelf in te typen.
--}}
<x-layouts.site :title="$title" :breadcrumbs="[['title' => $title, 'url' => url()->current()]]">
    <div class="mx-auto flex w-full max-w-xl flex-col gap-6 p-4" data-qr-scanner>
        <div>
            <h1 class="text-2xl font-bold">{{ $title }}</h1>
            <p class="text-sm text-muted-foreground">{{ $description }}</p>
        </div>

        {{-- Camerabeeld, verschijnt na "Scannen met camera" --}}
        <div class="relative hidden overflow-hidden rounded-xl border bg-black" data-camera-view>
            <video class="aspect-square w-full object-cover" muted playsinline></video>
            <div class="pointer-events-none absolute inset-[15%] rounded-2xl border-4 border-white/80 shadow-[0_0_0_9999px_rgba(0,0,0,0.35)]"></div>
            <p class="absolute inset-x-0 bottom-3 text-center text-sm font-medium text-white">Houd de QR-code binnen het kader</p>
        </div>
        <canvas class="hidden"></canvas>

        <button type="button" class="btn btn-lg btn-primary hidden h-14 text-base" data-camera-button>
            <x-icon name="camera" class="size-5" data-camera-on />
            <x-icon name="camera-off" class="hidden size-5" data-camera-off />
            <span data-camera-label>Scannen met camera</span>
        </button>
        <p class="hidden rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-500/10 dark:text-amber-200" data-camera-insecure>
            Scannen met de camera kan alleen via een beveiligde verbinding (https) of op localhost. Gebruik een handscanner of typ de code in.
        </p>
        <p class="hidden rounded-lg bg-muted p-3 text-sm" data-camera-unsupported>
            Deze browser kan de camera niet gebruiken. Gebruik een handscanner of typ de code in.
        </p>
        <p class="hidden text-sm text-red-600" data-camera-error></p>

        <form method="POST" action="{{ $action }}" class="card grid gap-3" data-scan-form>
            @csrf
            <label for="code" class="label text-base">
                <x-icon name="keyboard" class="size-5" />
                Handscanner of handmatig invoeren
            </label>
            <input id="code" name="code" placeholder="SP123456789012" autofocus autocomplete="off" autocapitalize="characters" class="input h-14 font-mono text-lg">
            <x-input-error for="code" />
            <button type="submit" class="btn btn-lg btn-outline">
                <x-icon name="scan-line" />
                Pakket zoeken
            </button>
        </form>
    </div>
</x-layouts.site>
