@props(['label', 'value' => null])
{{-- Een gegeven met een klein label erboven, voor detailpagina's. --}}
<div>
    <dt class="text-xs text-muted-foreground uppercase">{{ $label }}</dt>
    <dd class="font-medium break-words">
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @else
            {{ $value ?? '–' }}
        @endif
    </dd>
</div>
