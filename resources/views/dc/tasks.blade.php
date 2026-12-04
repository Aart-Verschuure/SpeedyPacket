{{-- Taken: de coördinator geeft taken door, de magazijnmedewerker rondt ze af. --}}
@php
    $tasks = collect($tasks);
    $open = $tasks->filter(fn ($t) => ! $t['completed_at']);
    $done = $tasks->filter(fn ($t) => $t['completed_at']);
@endphp
<x-layouts.site title="Taken" :breadcrumbs="[['title' => 'Distributiecentrum', 'url' => route('dc.index')], ['title' => 'Taken', 'url' => route('dc.tasks.index')]]">
    <div class="flex flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold">Taken</h1>
            <p class="text-sm text-muted-foreground">{{ $canCreate ? 'Geef taken door aan de magazijnmedewerkers.' : 'De taken die de coördinator aan jou heeft gegeven.' }}</p>
        </div>

        <div class="{{ $canCreate ? 'grid gap-6 lg:grid-cols-[1fr_22rem]' : '' }}">
            <div class="grid h-fit gap-6">
                <x-dc.task-list title="Open" :tasks="$open" />
                @if ($done->isNotEmpty())
                    <x-dc.task-list title="Afgerond" :tasks="$done" />
                @endif
            </div>

            @if ($canCreate)
                <form method="POST" action="{{ route('dc.tasks.store') }}" class="card grid h-fit gap-4">
                    @csrf
                    <h2 class="font-semibold">Nieuwe taak</h2>
                    <div class="grid gap-2">
                        <label for="employee_id" class="label">Magazijnmedewerker</label>
                        <select id="employee_id" name="employee_id" required class="select">
                            <option value="" disabled @selected(! old('employee_id'))>Kies een medewerker</option>
                            @foreach ($employees as $e)
                                <option value="{{ $e['id'] }}" @selected(old('employee_id') == $e['id'])>{{ $e['name'] }}</option>
                            @endforeach
                        </select>
                        <x-input-error for="employee_id" />
                    </div>
                    <div class="grid gap-2">
                        <label for="description" class="label">Wat moet er gebeuren?</label>
                        <textarea id="description" name="description" required maxlength="255" rows="3" class="rounded-md border bg-background px-3 py-2 text-sm">{{ old('description') }}</textarea>
                        <x-input-error for="description" />
                    </div>
                    <div class="grid gap-2">
                        <label for="tracking_codes" class="label">Trackingcodes (optioneel)</label>
                        <input id="tracking_codes" name="tracking_codes" value="{{ old('tracking_codes') }}" placeholder="SP123…, SP456…" class="input font-mono">
                        <x-input-error for="tracking_codes" />
                    </div>
                    <button type="submit" class="btn btn-primary"><x-icon name="send" />Taak doorgeven</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.site>
