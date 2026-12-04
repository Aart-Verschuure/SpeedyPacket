@props(['logs'])
{{-- De statusgeschiedenis, nieuwste bovenaan. --}}
@if (count($logs) === 0)
    <p class="text-sm text-muted-foreground">Er zijn nog geen statusupdates.</p>
@else
    <ol class="space-y-4 border-l pl-6">
        @foreach ($logs as $log)
            <li class="relative">
                <span class="absolute top-1.5 -left-[1.95rem] size-3 rounded-full ring-4 ring-background {{ $loop->first ? 'bg-[#3753a2]' : 'bg-muted-foreground/40' }}"></span>
                <p class="{{ $loop->first ? 'font-semibold' : 'font-medium' }}">{{ $log['phase'] }}</p>
                <p class="text-sm text-muted-foreground">
                    {{ $log['date'] }}
                    @isset($log['by'])
                        @if ($log['by']) · {{ $log['by'] }} @endif
                    @endisset
                </p>
            </li>
        @endforeach
    </ol>
@endif
