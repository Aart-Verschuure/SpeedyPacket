{{-- Instellingen: licht, donker of de instelling van het systeem (zie appearance.js). --}}
<x-layouts.settings title="Weergave">
    <h1 class="sr-only">Weergave</h1>
    <div class="space-y-6">
        <x-heading :small="true" title="Weergave" description="Kies hoe de applicatie eruitziet" />
        <div class="inline-flex gap-1 rounded-lg bg-muted p-1">
            @foreach (['light' => ['Licht', 'sun'], 'dark' => ['Donker', 'moon'], 'system' => ['Systeem', 'monitor']] as $value => [$label, $icon])
                <button type="button" data-appearance="{{ $value }}" class="flex cursor-pointer items-center rounded-md px-3.5 py-1.5 text-sm text-muted-foreground transition hover:bg-background/60 [&.is-active]:bg-background [&.is-active]:text-foreground [&.is-active]:shadow-xs">
                    <x-icon :name="$icon" class="-ml-1 size-4" />
                    <span class="ml-1.5">{{ $label }}</span>
                </button>
            @endforeach
        </div>
    </div>
</x-layouts.settings>
