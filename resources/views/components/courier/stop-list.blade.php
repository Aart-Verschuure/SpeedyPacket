@props(['stops'])
@use('App\Support\Format')
<ul class="divide-y rounded-xl border">
    @foreach ($stops as $stop)
        <li>
            <a href="{{ route('courier.packages.show', $stop['id']) }}" class="flex items-center gap-3 p-4 active:bg-muted">
                <x-icon name="map-pin" class="size-5 shrink-0 text-[#3753a2]" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">{{ $stop['address'] }}</p>
                    <p class="text-sm text-muted-foreground">{{ $stop['postal_code'] }} {{ $stop['city'] }} · {{ $stop['receiver_name'] }}</p>
                    <p class="text-xs text-muted-foreground">{{ Format::timeSlot($stop['time_slot']) }}</p>
                </div>
                <x-icon name="chevron-right" class="size-5 text-muted-foreground" />
            </a>
        </li>
    @endforeach
</ul>
