<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' — twinkle' : 'twinkle' }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">

        <x-theme-init-script />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=JetBrains+Mono:wght@400..600&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas text-ink antialiased">
        <div class="min-h-[100dvh] flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
            <div class="flex flex-col items-center gap-3">
                <a href="{{ route('home') }}" class="logo-twinkle text-4xl text-ink-strong select-none">
                    Twinkle
                </a>
                <nav class="flex items-center gap-4 text-sm text-accent">
                    <a href="{{ route('home') }}" class="hover:underline">{{ __('Home') }}</a>
                    <a href="{{ route('communities.index') }}" class="hover:underline">{{ __('Communities') }}</a>
                </nav>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-5 panel-elevated border border-hairline/20 rounded-xl overflow-hidden">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
