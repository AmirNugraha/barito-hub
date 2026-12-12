<div
    x-data
    x-on:keydown.window="if ($event.key === '/' && ! ['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && ! $event.target.isContentEditable) { $event.preventDefault(); $refs.search.focus() }"
    class="flex flex-col gap-6"
>
    <section aria-labelledby="judul-katalog" class="flex flex-col gap-4">
        <div>
            <h1 id="judul-katalog" class="text-2xl font-bold text-emerald-900 sm:text-3xl dark:text-emerald-200">{{ __('catalog.heading') }}</h1>
            <p class="mt-1 text-slate-600 dark:text-slate-300">{{ __('catalog.tagline') }}</p>
        </div>

        <div class="relative max-w-xl">
            <label for="cari-layanan" class="sr-only">{{ __('catalog.search_label') }}</label>
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
            <input
                id="cari-layanan"
                x-ref="search"
                type="search"
                wire:model.live.debounce.250ms="search"
                placeholder="{{ __('catalog.search_placeholder') }}"
                autocomplete="off"
                aria-describedby="pintasan-cari"
                class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-12 text-slate-900 placeholder:text-slate-500 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
            >
            <kbd id="pintasan-cari" class="absolute right-3 top-1/2 -translate-y-1/2 rounded border border-slate-300 px-1.5 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300" title="{{ __('catalog.search_shortcut') }}">/</kbd>
        </div>
    </section>

    @if ($announcements !== [])
        <section aria-label="{{ __('catalog.announcements') }}" class="flex flex-col gap-3">
            @foreach ($announcements as $announcement)
                @include('hub::partials.announcement', ['announcement' => $announcement])
            @endforeach
        </section>
    @endif

    @if ($favoriteSlugs !== null && $search === '')
        <section aria-labelledby="judul-favorit" class="flex flex-col gap-3">
            <h2 id="judul-favorit" class="flex items-center gap-2 text-lg font-semibold text-emerald-900 dark:text-emerald-200">
                <x-heroicon-s-star class="size-5 text-amber-500" aria-hidden="true" />
                {{ __('catalog.favorites.heading') }}
            </h2>
            @error('favorite')
                <p role="alert" class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
            @if ($pinned === [])
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('catalog.favorites.hint') }}</p>
            @else
                <ul role="list" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($pinned as $service)
                        @include('hub::partials.service-card', ['service' => $service, 'section' => 'favorit', 'favorite' => true, 'health' => $statuses[$service->slug] ?? null])
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    <section aria-label="{{ __('catalog.services') }}">
        <p class="sr-only" aria-live="polite">{{ trans_choice('catalog.result_count', count($services), ['count' => count($services)]) }}</p>

        @if ($services === [])
            <p class="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                {{ $search === '' ? __('catalog.empty') : __('catalog.no_results', ['term' => $search]) }}
            </p>
        @else
            <ul role="list" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    @include('hub::partials.service-card', [
                        'service' => $service,
                        'favorite' => $favoriteSlugs === null ? null : in_array($service->slug, $favoriteSlugs, true),
                        'health' => $statuses[$service->slug] ?? null,
                    ])
                @endforeach
            </ul>
        @endif
    </section>
</div>
