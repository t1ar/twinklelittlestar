<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Twinkle') }}</title>

        <script>
            if (localStorage.getItem('theme') === 'light') {
                document.documentElement.classList.add('light-theme');
            }
            if (localStorage.getItem('sidebarCollapsed') === 'true') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        </script>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=JetBrains+Mono:wght@400..600&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/app.js', 'resources/js/shell.js'])
    </head>
    <body class="bg-canvas text-ink antialiased">
        <x-twinkle-shell :active="$active ?? ''">
            @isset($header)
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                    {{ $header }}
                </div>
            @endisset

            <div>
                {{ $slot }}
            </div>
        </x-twinkle-shell>
    </body>
</html>
