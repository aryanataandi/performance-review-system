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
    </head>
    <body class="font-sans text-base-content antialiased">
        <main class="min-h-screen bg-base-200">
            <div class="mx-auto flex min-h-screen w-full max-w-6xl items-center justify-center px-4 py-8">
                <div class="grid w-full items-center gap-8 lg:grid-cols-[1fr_420px]">
                    <section class="hidden lg:block">
                        <a href="/" class="inline-flex items-center gap-3" wire:navigate>
                            @php
                                $logo = \App\Models\Setting::getVal('app_logo');
                                $appName = \App\Models\Setting::getVal('app_name', config('app.name', 'Laravel'));
                            @endphp
                            @if ($logo)
                                <img src="{{ asset('storage/' . $logo) }}" alt="Logo" class="h-12 w-12 object-contain">
                            @else
                                <x-application-logo class="h-12 w-12 text-primary" />
                            @endif
                            <span class="text-2xl font-semibold">{{ $appName }}</span>
                        </a>
                        <h1 class="mt-8 text-4xl font-semibold tracking-normal">
                            Sign in to manage performance reviews.
                        </h1>
                        <p class="mt-4 max-w-xl text-base opacity-70">
                            Keep review cycles, users, and role access organized in one workspace.
                        </p>
                    </section>

                    <section class="card border border-base-300 bg-base-100 shadow-xl">
                        <div class="card-body">
                            <div class="mb-2 flex justify-center lg:hidden">
                                <a href="/" wire:navigate>
                                    @if ($logo)
                                        <img src="{{ asset('storage/' . $logo) }}" alt="Logo" class="h-12 w-12 object-contain">
                                    @else
                                        <x-application-logo class="h-12 w-12 text-primary" />
                                    @endif
                                </a>
                            </div>

                            {{ $slot }}
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </body>
</html>
