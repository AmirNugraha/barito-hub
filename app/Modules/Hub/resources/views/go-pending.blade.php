<x-hub::layouts.public :title="__('catalog.pending_title').' · '.config('app.name')">
    <div class="mx-auto flex max-w-xl flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <x-heroicon-o-lock-closed class="size-10 text-emerald-800 dark:text-emerald-300" aria-hidden="true" />
        <h1 class="text-xl font-bold">{{ __('catalog.pending_title') }}</h1>
        <p class="text-slate-700 dark:text-slate-200">{{ __('catalog.pending_body', ['application' => $decision->applicationName]) }}</p>
        <a href="{{ route('services.show', ['slug' => $decision->serviceSlug]) }}" class="self-start rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
            {{ __('catalog.back_to_service', ['service' => $decision->serviceName]) }}
        </a>
    </div>
</x-hub::layouts.public>
