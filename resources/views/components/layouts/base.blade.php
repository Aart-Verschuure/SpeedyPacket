@props(['title' => null])
{{-- De basis van elke pagina: <head>, lettertype, CSS/JS en de lichte/donkere weergave. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' - '.config('app.name') : config('app.name') }}</title>

        {{-- Donkere modus direct toepassen, zodat de pagina niet eerst wit flitst. --}}
        <script>
            (function () {
                const appearance = localStorage.getItem('appearance') || '{{ $appearance ?? 'system' }}';
                const dark = appearance === 'dark' || (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            })();
        </script>

        <style>
            html { background-color: oklch(1 0 0); }
            html.dark { background-color: oklch(0.145 0 0); }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="font-sans antialiased">
        {{ $slot }}

        <x-toast />
        @stack('scripts')
    </body>
</html>
