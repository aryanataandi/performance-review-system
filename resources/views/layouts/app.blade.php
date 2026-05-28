<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Models\Setting::getVal('app_theme', 'light') }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ \App\Models\Setting::getVal('app_name', config('app.name', 'Laravel')) }}</title>

        @php
            $favicon = \App\Models\Setting::getVal('app_favicon');
        @endphp
        @if ($favicon)
            <link rel="icon" href="{{ asset('storage/' . $favicon) }}">
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- TomSelect -->
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    </head>
    <body class="bg-base-200 font-sans text-base-content antialiased">
        <div class="drawer min-h-screen lg:drawer-open">
            <input id="app-sidebar-drawer" type="checkbox" class="drawer-toggle" />

            <div class="drawer-content flex min-h-screen flex-col">
                <div class="navbar border-b border-base-300 bg-base-100 lg:hidden">
                    <div class="flex-none">
                        <label for="app-sidebar-drawer" class="btn btn-square btn-ghost" aria-label="Open sidebar">
                            <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </label>
                    </div>
                    <div class="flex-1">
                        <a href="{{ route('dashboard') }}" class="btn btn-ghost text-base font-semibold" wire:navigate>
                            {{ \App\Models\Setting::getVal('app_name', config('app.name', 'Laravel')) }}
                        </a>
                    </div>
                </div>

                @if (isset($header))
                    <header class="border-b border-base-300 bg-base-100">
                        <div class="px-4 py-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endif

                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    {{ $slot }}
                </main>
            </div>

            <div class="drawer-side z-40">
                <label for="app-sidebar-drawer" aria-label="Close sidebar" class="drawer-overlay"></label>
                <livewire:layout.navigation />
            </div>
        </div>
    </body>
</html>
