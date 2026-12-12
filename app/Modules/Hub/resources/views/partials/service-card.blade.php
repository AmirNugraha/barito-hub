@php
    /** @var \App\Modules\Hub\Catalog\CatalogService $service */
    /** @var bool|null $favorite null bila tamu (tombol sematkan tidak tampil) */
    /** @var string|null $health up|down|null */
    $direct = $service->directApplication();
    $favorite ??= null;
    $health ??= null;
@endphp
<li class="relative" wire:key="{{ $section ?? 'semua' }}-{{ $service->slug }}">
    <a
        @if ($direct)
            href="{{ $direct->goUrl() }}" target="_blank" rel="noopener noreferrer"
            aria-label="{{ __('catalog.open_app_aria', ['name' => $service->name]) }}"
        @else
            href="{{ $service->url() }}" wire:navigate
        @endif
        class="group flex h-full flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-700 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500"
    >
        <div class="flex items-start justify-between gap-3">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                <x-dynamic-component :component="$service->icon" class="size-7" aria-hidden="true" />
            </span>
            @include('hub::partials.access-badges', ['requiresLogin' => $service->requiresLogin, 'officeOnly' => $service->officeOnly])
        </div>
        <div class="flex flex-1 flex-col gap-1">
            <h2 class="flex items-center gap-2 text-base font-semibold text-slate-900 group-hover:text-emerald-800 dark:text-slate-50 dark:group-hover:text-emerald-300">
                @include('hub::partials.health-dot', ['status' => $health])
                <span>
                    {{ $service->name }}
                    @if ($direct)
                        <x-heroicon-o-arrow-top-right-on-square class="ml-1 inline size-4 align-text-top" aria-hidden="true" />
                    @endif
                </span>
            </h2>
            @if ($service->shortDescription)
                <p class="line-clamp-1 text-sm text-slate-600 dark:text-slate-300">{{ $service->shortDescription }}</p>
            @endif
        </div>
        @if ($service->tags !== [])
            <p class="pr-10 text-xs font-medium text-emerald-800 dark:text-emerald-300">{{ $service->tags[0] }}</p>
        @endif
    </a>
    @if ($favorite !== null)
        {{-- Di luar <a>: tombol di dalam tautan bukan HTML yang sah. --}}
        <button
            type="button"
            wire:click="toggleFavorite('{{ $service->slug }}')"
            aria-pressed="{{ $favorite ? 'true' : 'false' }}"
            aria-label="{{ __($favorite ? 'catalog.favorites.unpin' : 'catalog.favorites.pin', ['name' => $service->name]) }}"
            title="{{ __($favorite ? 'catalog.favorites.unpin' : 'catalog.favorites.pin', ['name' => $service->name]) }}"
            class="absolute bottom-3 right-3 rounded-full p-1.5 text-slate-400 hover:bg-amber-50 hover:text-amber-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:hover:bg-slate-800 {{ $favorite ? 'text-amber-500' : '' }}"
        >
            @if ($favorite)
                <x-heroicon-s-star class="size-5" aria-hidden="true" />
            @else
                <x-heroicon-o-star class="size-5" aria-hidden="true" />
            @endif
        </button>
    @endif
</li>
