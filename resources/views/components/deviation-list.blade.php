@props(['deviations'])
{{-- Vastgelegde afwijkingen. Medewerkers zien ook wie het meldde en de toelichting. --}}
@if (count($deviations) > 0)
    <ul class="grid gap-2">
        @foreach ($deviations as $d)
            <li class="flex gap-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm dark:border-amber-500/40 dark:bg-amber-500/10">
                <x-icon name="triangle-alert" class="mt-0.5 size-4 shrink-0 text-amber-600" />
                <div>
                    <p class="font-medium">{{ $d['type'] }}</p>
                    @if (! empty($d['notes']))
                        <p>{{ $d['notes'] }}</p>
                    @endif
                    <p class="text-xs text-muted-foreground">{{ $d['date'] }}@if (! empty($d['by'])) · {{ $d['by'] }}@endif</p>
                </div>
            </li>
        @endforeach
    </ul>
@endif
