{{--
    Melding rechtsonder na een actie, bijvoorbeeld "Pakket afgeleverd.".
    De controller zet die met session()->flash('toast', [...]).
--}}
@php
    $toast = session('toast');
    $styles = [
        'success' => ['icon' => 'circle-check', 'class' => 'text-green-600'],
        'warning' => ['icon' => 'triangle-alert', 'class' => 'text-amber-600'],
        'error' => ['icon' => 'circle-alert', 'class' => 'text-red-600'],
        'info' => ['icon' => 'info', 'class' => 'text-[#3753a2]'],
    ];
@endphp
@if ($toast)
    @php($style = $styles[$toast['type']] ?? $styles['info'])
    <div data-toast role="status" class="fixed right-4 bottom-4 z-50 flex max-w-sm items-start gap-3 rounded-lg border bg-popover p-4 text-sm text-popover-foreground shadow-lg transition-opacity duration-300">
        <x-icon :name="$style['icon']" class="mt-0.5 size-4 shrink-0 {{ $style['class'] }}" />
        <p class="flex-1">{{ $toast['message'] }}</p>
        <button type="button" data-toast-close class="text-muted-foreground hover:text-foreground" aria-label="Sluiten">
            <x-icon name="x" />
        </button>
    </div>
@endif
