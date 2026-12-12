<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ __('catalog.meta_description') }}">
        <title>{{ $title ?? config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
        <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:text-emerald-900 focus:ring-2 focus:ring-emerald-700">
            {{ __('catalog.skip_to_content') }}
        </a>

        <header class="border-b border-emerald-900/10 bg-emerald-800 text-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 rounded text-lg font-semibold tracking-tight focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    @if ($identity->logoUrl)
                        <img src="{{ $identity->logoUrl }}" alt="" class="h-10 w-auto rounded bg-white/90 p-0.5" width="40" height="40">
                    @endif
                    <span>
                        {{ config('app.name') }}
                        <span class="block text-xs font-normal text-emerald-50">{{ $identity->name }}</span>
                    </span>
                </a>
                <nav aria-label="{{ __('catalog.nav_label') }}" class="flex items-center gap-4 text-sm">
                    <a href="{{ route('home') }}" wire:navigate class="rounded px-1 underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-white">{{ __('catalog.nav_home') }}</a>
                    <a href="{{ route('about') }}" wire:navigate class="rounded px-1 underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-white">{{ __('catalog.nav_about') }}</a>
                    @auth
                        <a href="{{ route('proposals.create') }}" wire:navigate class="rounded px-1 underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-white">{{ __('catalog.nav_proposals') }}</a>
                        @if (auth()->user()->canAccessPanel(filament()->getPanel('admin')))
                            <a href="{{ route('filament.admin.pages.dashboard') }}" class="rounded px-1 underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-white">{{ __('login.admin_panel') }}</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-2">
                            @csrf
                            <span class="hidden text-emerald-50 sm:inline">{{ __('login.logged_in_as', ['name' => auth()->user()->name]) }}</span>
                            <button type="submit" class="rounded border border-white/60 px-2 py-1 hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">{{ __('login.logout') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="rounded border border-white/60 px-2 py-1 hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">{{ __('login.title') }}</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main id="konten" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white py-6 text-sm text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>{{ $identity->footer ?? __('catalog.footer', ['year' => now()->year, 'institution' => $identity->name]) }}</p>
                <a href="{{ $identity->privacyUrl }}" class="rounded underline underline-offset-4 hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:hover:text-emerald-200">{{ __('privacy.link') }}</a>
            </div>
        </footer>
    </body>
</html>
