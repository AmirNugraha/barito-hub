<x-hub::layouts.public :title="__('login.title').' · '.config('app.name')">
    <div class="mx-auto flex max-w-md flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h1 class="text-xl font-bold">{{ __('login.heading') }}</h1>
        <p class="text-slate-700 dark:text-slate-200">{{ __('login.intro') }}</p>

        @error('throttle')
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200" role="alert">{{ $message }}</p>
        @enderror

        @if ($googleEnabled)
            <a href="{{ route('login.google') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                <x-heroicon-o-arrow-right-end-on-rectangle class="size-5" aria-hidden="true" />
                {{ __('login.google_button') }}
            </a>
        @else
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100" role="status">{{ __('login.google_disabled') }}</p>
        @endif

        @if (app(\App\Modules\Hub\Auth\LocalLogin::class)->available())
            <a href="{{ route('login.local') }}" class="inline-flex items-center justify-center rounded-lg border border-amber-400 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-950 hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
                {{ __('login.local.link') }}
            </a>
        @endif

        <p class="text-xs text-slate-600 dark:text-slate-300">
            {{ __('login.privacy') }}
            <a href="{{ $identity->privacyUrl }}" class="underline underline-offset-2">{{ __('privacy.link') }}</a>
        </p>
    </div>
</x-hub::layouts.public>
