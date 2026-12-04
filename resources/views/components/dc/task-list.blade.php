@props(['title', 'tasks'])
<section class="rounded-xl border">
    <h2 class="border-b p-4 font-semibold">{{ $title }} ({{ count($tasks) }})</h2>
    @if (count($tasks) === 0)
        <div class="p-8 text-center text-sm text-muted-foreground">
            <x-icon name="clipboard-list" class="mx-auto mb-2 size-8" />
            Geen taken.
        </div>
    @else
        <ul class="divide-y">
            @foreach ($tasks as $task)
                <li class="flex flex-wrap items-start justify-between gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="{{ $task['completed_at'] ? 'text-muted-foreground line-through' : 'font-medium' }}">{{ $task['description'] }}</p>
                        <p class="text-xs text-muted-foreground">
                            Voor {{ $task['employee'] }} · van {{ $task['coordinator'] }} · {{ $task['created_at'] }}@if ($task['completed_at']) · afgerond {{ $task['completed_at'] }}@endif
                        </p>
                        @if (count($task['packages']) > 0)
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach ($task['packages'] as $p)
                                    <a href="{{ route('dc.packages.show', $p['id']) }}" class="rounded bg-muted px-2 py-0.5 font-mono text-xs hover:underline">{{ $p['tracking_code'] }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @if ($task['can_complete'])
                        <form method="POST" action="{{ route('dc.tasks.complete', $task['id']) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline"><x-icon name="check-circle-2" />Afronden</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
