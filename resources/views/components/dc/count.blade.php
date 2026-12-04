@props(['value'])
{{-- Een aantal in een bolletje; rood als er niemand is. --}}
<span @class([
    'inline-flex min-w-8 justify-center rounded-full px-2 py-0.5 font-semibold',
    'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300' => $value === 0,
    'bg-[#3753a2]/10 text-[#3753a2] dark:text-blue-300' => $value !== 0,
])>{{ $value }}</span>
