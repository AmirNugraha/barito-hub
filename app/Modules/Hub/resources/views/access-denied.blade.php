<x-hub::layouts.public :title="__('access.title').' · '.config('app.name')">
    <div class="mx-auto flex max-w-xl flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900" role="alert">
        <x-heroicon-o-lock-closed class="size-10 text-emerald-800 dark:text-emerald-300" aria-hidden="true" />
        <h1 class="text-xl font-bold">{{ __('access.title') }}</h1>
        <p class="text-slate-700 dark:text-slate-200">{{ __('access.'.$reason) }}</p>

        @if ($serviceName)
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ $serviceName }}</p>
        @endif

        <div class="flex flex-wrap gap-3">
            @if ($reason === 'results.need_login' || str_starts_with($reason, 'login.'))
                <a href="{{ route('login') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                    {{ __('access.login_again') }}
                </a>
            @endif

            @if ($serviceSlug)
                <a href="{{ route('services.show', ['slug' => $serviceSlug]) }}" class="rounded-lg border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 dark:text-emerald-200 dark:hover:bg-emerald-950">
                    {{ __('access.back_to_service', ['service' => $serviceName]) }}
                </a>
            @else
                <a href="{{ route('home') }}" class="rounded-lg border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 dark:text-emerald-200 dark:hover:bg-emerald-950">
                    {{ __('access.back_home') }}
                </a>
            @endif
        </div>

        <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('access.help') }}</p>
    </div>
</x-hub::layouts.public>
