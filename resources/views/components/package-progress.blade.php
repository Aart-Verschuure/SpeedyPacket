@props(['step'])
@php
    // De 15 fases zijn samengevat in 5 duidelijke stappen voor de klant.
    // "from" is de eerste fase (0 t/m 14) die bij die stap hoort.
    $stages = [
        ['label' => 'Aangemeld', 'from' => 0, 'icon' => 'package'],
        ['label' => 'Distributiecentrum', 'from' => 4, 'icon' => 'warehouse'],
        ['label' => 'Verzamelpunt', 'from' => 9, 'icon' => 'building-2'],
        ['label' => 'Onderweg', 'from' => 13, 'icon' => 'truck'],
        ['label' => 'Bezorgd', 'from' => 14, 'icon' => 'check'],
    ];
    $current = 0;
    foreach ($stages as $i => $stage) {
        if ($step >= $stage['from']) {
            $current = $i;
        }
    }
@endphp
<ol class="grid grid-cols-5 gap-2">
    @foreach ($stages as $i => $stage)
        @php
            $done = $i < $current;
            $active = $i === $current;
        @endphp
        <li class="relative flex flex-col items-center text-center">
            @if ($i > 0)
                <span class="absolute top-5 right-1/2 h-0.5 w-full -translate-y-1/2 {{ $i <= $current ? 'bg-[#3753a2]' : 'bg-muted' }}"></span>
            @endif
            <span @class([
                'relative flex size-10 items-center justify-center rounded-full border-2',
                'border-[#3753a2] bg-[#3753a2] text-white' => $done,
                'border-[#3753a2] bg-background text-[#3753a2]' => $active,
                'border-muted bg-background text-muted-foreground' => ! $done && ! $active,
            ])>
                <x-icon :name="$stage['icon']" class="size-5" />
            </span>
            <span class="mt-2 text-xs {{ $done || $active ? 'font-semibold' : 'text-muted-foreground' }}">{{ $stage['label'] }}</span>
        </li>
    @endforeach
</ol>
