<div class="flex flex-col gap-6">
    <nav aria-label="{{ __('catalog.breadcrumb') }}" class="text-sm">
        <a href="{{ route('home') }}" wire:navigate class="rounded text-emerald-800 underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:text-emerald-300">
            &larr; {{ __('catalog.back_to_catalog') }}
        </a>
    </nav>

    <header class="flex flex-col gap-4 sm:flex-row sm:items-start">
        <span class="flex size-16 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
            <x-dynamic-component :component="$service->icon" class="size-10" aria-hidden="true" />
        </span>
        <div class="flex flex-col gap-2">
            <h1 class="text-2xl font-bold text-emerald-900 sm:text-3xl dark:text-emerald-200">{{ $service->name }}</h1>
            @include('hub::partials.access-badges', ['requiresLogin' => $service->requiresLogin, 'officeOnly' => $service->officeOnly])
            @if ($service->shortDescription)
                <p class="text-slate-700 dark:text-slate-200">{{ $service->shortDescription }}</p>
            @endif
        </div>
    </header>

    @foreach ($service->announcements as $announcement)
        @include('hub::partials.announcement', ['announcement' => $announcement])
    @endforeach

    <div class="grid gap-6 lg:grid-cols-3">
        <section aria-labelledby="judul-aplikasi" class="flex flex-col gap-3 lg:col-span-2">
            <h2 id="judul-aplikasi" class="text-lg font-semibold">{{ __('catalog.applications') }}</h2>

            @forelse ($service->applications as $application)
                <article class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-col gap-1">
                        <h3 class="flex items-center gap-2 font-semibold">
                            @include('hub::partials.health-dot', ['status' => $health->forApplication($application)])
                            {{ $application->name }}
                        </h3>
                        @if ($application->description)
                            <p class="text-sm text-slate-600 dark:text-slate-300">{{ $application->description }}</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                            @include('hub::partials.access-badges', ['requiresLogin' => $application->requiresLogin, 'officeOnly' => $application->officeOnly])
                            @if ($application->ownerUnit)
                                <span>{{ __('catalog.owner', ['owner' => $application->ownerUnit]) }}</span>
                            @endif
                        </div>
                    </div>
                    <a
                        href="{{ $application->goUrl() }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
                    >
                        {{ __('catalog.open') }}
                        <span class="sr-only">{{ $application->name }} {{ __('catalog.new_tab') }}</span>
                        <x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" />
                    </a>
                </article>
            @empty
                <p class="rounded-lg border border-dashed border-slate-300 bg-white p-6 text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">{{ __('catalog.no_applications') }}</p>
            @endforelse

            @if ($service->description)
                <h2 class="mt-4 text-lg font-semibold">{{ __('catalog.about_service') }}</h2>
                <div class="whitespace-pre-line text-slate-700 dark:text-slate-200">{{ $service->description }}</div>
            @endif
        </section>

        <aside aria-labelledby="judul-info" class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <h2 id="judul-info" class="text-lg font-semibold">{{ __('catalog.information') }}</h2>
            <dl class="flex flex-col gap-3 text-sm">
                @if ($service->ownerUnitName)
                    <div><dt class="font-medium text-slate-600 dark:text-slate-300">{{ __('catalog.owner_unit') }}</dt><dd>{{ $service->ownerUnitName }}</dd></div>
                @endif
                @if ($service->contactName || $service->contactPhone)
                    <div>
                        <dt class="font-medium text-slate-600 dark:text-slate-300">{{ __('catalog.contact') }}</dt>
                        <dd>{{ $service->contactName }} @if ($service->contactPhone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $service->contactPhone) }}" class="text-emerald-800 underline dark:text-emerald-300">{{ $service->contactPhone }}</a>@endif</dd>
                    </div>
                @endif
                @if ($service->serviceHours)
                    <div><dt class="font-medium text-slate-600 dark:text-slate-300">{{ __('catalog.service_hours') }}</dt><dd>{{ $service->serviceHours }}</dd></div>
                @endif
                @if ($service->guideUrl)
                    <div>
                        <dt class="font-medium text-slate-600 dark:text-slate-300">{{ __('catalog.guide') }}</dt>
                        <dd><a href="{{ $service->guideUrl }}" target="_blank" rel="noopener noreferrer" class="text-emerald-800 underline dark:text-emerald-300">{{ __('catalog.guide_link') }}<span class="sr-only"> {{ __('catalog.new_tab') }}</span></a></dd>
                    </div>
                @endif
                @if ($service->tags !== [])
                    <div><dt class="font-medium text-slate-600 dark:text-slate-300">{{ __('catalog.tags') }}</dt><dd>{{ implode(', ', $service->tags) }}</dd></div>
                @endif
            </dl>
        </aside>
    </div>
</div>
