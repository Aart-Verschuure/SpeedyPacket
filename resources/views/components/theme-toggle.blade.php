{{-- Knop om te wisselen tussen licht, donker en de instelling van het systeem. --}}
<details class="dropdown relative">
    <summary class="flex size-9 cursor-pointer list-none items-center justify-center rounded-full border transition hover:bg-muted" aria-label="Weergave wijzigen (licht of donker)" title="Licht / donker">
        <x-icon name="sun" class="size-4 dark:hidden" />
        <x-icon name="moon" class="hidden size-4 dark:block" />
    </summary>
    <div class="absolute right-0 z-50 mt-2 w-40 rounded-md border bg-popover p-1 text-popover-foreground shadow-md">
        @foreach (['light' => ['Licht', 'sun'], 'dark' => ['Donker', 'moon'], 'system' => ['Systeem', 'monitor']] as $value => [$label, $icon])
            <button type="button" data-appearance="{{ $value }}" class="flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent">
                <x-icon :name="$icon" class="text-muted-foreground" />
                {{ $label }}
                <x-icon name="check" class="ml-auto hidden text-[#3753a2]" data-appearance-check />
            </button>
        @endforeach
    </div>
</details>
