@props(['name'])
{{-- Een icoon uit de Lucide-set. De SVG-bestanden staan in resources/icons. --}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'size-4']) }}>{!! file_get_contents(resource_path("icons/{$name}.svg")) !!}</svg>
