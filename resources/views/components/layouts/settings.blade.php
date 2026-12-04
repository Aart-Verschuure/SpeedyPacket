@props(['title'])
{{-- Instellingen: menu links (profiel, beveiliging, weergave), inhoud rechts. --}}
<x-layouts.site :title="$title" :breadcrumbs="[['title' => 'Instellingen', 'url' => route('profile.edit')], ['title' => $title, 'url' => url()->current()]]">
    <div class="px-4 py-6">
        <x-heading title="Instellingen" description="Beheer je profiel en accountinstellingen" />

        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full max-w-xl lg:w-48">
                <nav class="flex flex-col space-y-1" aria-label="Instellingen">
                    @foreach (['Profiel' => 'profile.edit', 'Beveiliging' => 'security.edit', 'Weergave' => 'appearance.edit'] as $label => $routeName)
                        <a href="{{ route($routeName) }}" @class(['btn btn-sm btn-ghost w-full justify-start', 'bg-muted' => request()->routeIs($routeName)])>{{ $label }}</a>
                    @endforeach
                </nav>
            </aside>

            <hr class="my-6 lg:hidden">

            <div class="flex-1 md:max-w-2xl">
                <section class="max-w-xl space-y-12">
                    {{ $slot }}
                </section>
            </div>
        </div>
    </div>
</x-layouts.site>
