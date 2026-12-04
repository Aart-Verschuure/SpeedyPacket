@props(['title', 'people'])
<div>
    <p class="mb-1 text-xs font-medium tracking-wide text-muted-foreground uppercase">{{ $title }}</p>
    @if (count($people) === 0)
        <p class="text-sm text-red-700 dark:text-red-300">Niemand</p>
    @else
        <ul class="text-sm">
            @foreach ($people as $p)
                <li>{{ $p['name'] }} <span class="text-muted-foreground">({{ $p['username'] }})</span></li>
            @endforeach
        </ul>
    @endif
</div>
